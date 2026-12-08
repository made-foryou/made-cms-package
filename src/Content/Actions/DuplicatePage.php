<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Collections\Collections;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\PageSlug;
use Made\CmsPackage\Content\Data\PageStrips;
use Made\CmsPackage\Content\Data\PageTagChoice;
use Made\CmsPackage\Content\Data\Strip;
use Made\CmsPackage\Content\Events\PageDuplicated;
use Made\CmsPackage\Content\Exceptions\ArticleNotInTree;
use Made\CmsPackage\Content\Exceptions\PagePathTaken;
use Made\CmsPackage\Content\Exceptions\PagePathTooLong;
use Made\CmsPackage\Content\Exceptions\PageSlugTooLong;
use Made\CmsPackage\Content\Exceptions\ParentPageDeleted;
use Made\CmsPackage\Content\Exceptions\ParentPageNotFound;
use Made\CmsPackage\Content\Menus\Menus;
use Made\CmsPackage\Content\Models\MenuItem;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\PageTag;
use Made\CmsPackage\Content\Strips\StripTypes;
use Made\CmsPackage\Support\Locale;

final class DuplicatePage
{
    use AsAction;

    public function __construct(
        private readonly StripTypes $stripTypes,
        private readonly Menus $menus,
        private readonly Collections $collections,
    ) {}

    /**
     * Copies a page into a new draft under the same parent, right after it: "{name} (kopie)" at the address of the
     * parent and "{slug}-kopie", numbered when that address is taken. The copy takes the type, the meta, the
     * visibility, the place in the main menu, the other menus (right after the page) and the share image of the page,
     * and its working copy as its draft, each
     * strip under an id of its own. A strip whose type left the catalogue stays behind: nothing renders it, and the
     * catalogue no longer says which of its values are files. The pages under the page stay where they are, and the
     * copy was never published. Duplicating the home page gives an ordinary page at the top; duplicating the overview
     * page of a collection gives a page without a type, because one page lists the articles. An article is never copied.
     *
     * It reads the page again with its row locked, so the copy holds what is stored now, and the share image cannot
     * leave the page before the copy holds it too.
     *
     * @param  int|null  $editorId  the editor who copies it; null when that is not known
     *
     * @throws ArticleNotInTree
     * @throws ParentPageNotFound
     * @throws ParentPageDeleted
     * @throws PageSlugTooLong
     * @throws PagePathTooLong when no slug fits at the address of the parent
     * @throws PagePathTaken when another request stores a page at the address at the same moment
     */
    public function handle(Page $page, ?int $editorId = null): Page
    {
        if ($page->collection !== null) {
            throw ArticleNotInTree::copy($page);
        }

        $path = null;

        try {
            [$copy, $original] = DB::transaction(function () use ($page, $editorId, &$path): array {
                $original = Page::query()->whereKey($page->getKey())->lockForUpdate()->firstOrFail();
                $parent = FindParentPage::run($original->parent_id);
                [$slug, $path] = $this->freeAddress(PagePath::fromString((string) $parent?->route?->path), $original->slug);
                $siblings = self::siblingIds($parent);
                $place = self::placeAfter($original, $siblings);

                $copy = Page::query()->make([
                    'parent_id' => $parent?->id,
                    'title' => (string) __('made-cms-package::pages.copy.title', ['title' => $original->title], Locale::launcher()),
                    'slug' => $slug->value,
                    'type' => $this->collections->ofOverviewType((string) $original->type) === null ? $original->type : null,
                    'position' => $place,
                    'in_menu' => $original->in_menu,
                    'hidden' => $original->hidden,
                    'meta_title' => $original->meta_title,
                    'meta_description' => $original->meta_description,
                    'in_sitemap' => $original->in_sitemap,
                    'indexable' => $original->indexable,
                    'share_image_id' => $original->share_image_id,
                ]);
                $copy->created_by = $editorId;
                NotePageEditor::run($copy, $editorId);
                $copy->save();
                $copy->route()->create(['path' => $path->value]);

                array_splice($siblings, $place, 0, [$copy->id]);
                RenumberPages::run($siblings);

                $this->copyStrips($copy, $original, $editorId);

                foreach (MenuItem::query()->ofPage($original)->orderBy('menu')->pluck('menu') as $menu) {
                    if ($this->menus->has($menu)) {
                        PutPageInMenu::run($copy, $menu, after: $original->id);
                    }
                }

                SyncPageTags::run($copy, new PageTagChoice(PageTag::query()->ofPage($original)->tagIds()));

                return [$copy->load('route'), $original];
            });
        } catch (UniqueConstraintViolationException $exception) {
            // Another request stored a page at the address after the check: the unique index of cms_routes is the
            // last guard, and the only one this transaction writes. Caught outside it, so it has been rolled back.
            throw $path === null ? $exception : PagePathTaken::at($path);
        }

        PageDuplicated::dispatch($copy, $original);

        return $copy;
    }

    /**
     * The first free address of a copy: "{slug}-kopie", then "{slug}-kopie-2" and so on (FindFreeSlug).
     *
     * @return array{PageSlug, PagePath}
     *
     * @throws PagePathTooLong
     * @throws PageSlugTooLong
     */
    private function freeAddress(PagePath $parent, string $slug): array
    {
        $word = Str::slug((string) __('made-cms-package::pages.copy.slug', [], Locale::launcher()));
        $copy = FindFreeSlug::run($parent, $slug, '-'.($word === '' ? 'copy' : $word));

        return [$copy, $parent->child($copy->value)];
    }

    /**
     * The ids of the pages of the tree under a parent, in the order of the menu.
     *
     * @return list<int>
     */
    private static function siblingIds(?Page $parent): array
    {
        return array_values(Page::query()->inTree()->childrenOf($parent)->inMenuOrder()->get()->map(static fn (Page $sibling): int => $sibling->id)->all());
    }

    /**
     * The place right after the original among its siblings; the siblings after it move one place further.
     *
     * @param  list<int>  $siblings
     */
    private static function placeAfter(Page $original, array $siblings): int
    {
        $at = array_search($original->id, $siblings, true);

        return $at === false ? count($siblings) : $at + 1;
    }

    /**
     * Gives the copy the working copy of the original as its draft, without the strips whose type left the
     * catalogue. The files of the draft and the share image get their places in the usage of the copy.
     */
    private function copyStrips(Page $copy, Page $original, ?int $editorId): void
    {
        $strips = array_values(array_map(
            CopyStrip::run(...),
            array_filter(
                PageStrips::fromArray($original->draft_strips ?? $original->strips)->strips,
                fn (Strip $strip): bool => $this->stripTypes->has($strip->type),
            ),
        ));

        if ($strips === []) {
            SyncMediaUsage::run($copy);

            return;
        }

        // ChangeDraft gives the files of the draft and the share image their places, as it does after every change.
        ChangeDraft::run($copy, static function (PageStrips $draft, Page $page) use ($strips): void {
            $page->draft_strips = (new PageStrips($strips))->toArray();
        }, $editorId);
    }
}
