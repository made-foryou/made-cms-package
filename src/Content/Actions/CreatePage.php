<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\NewPage;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\PageSlug;
use Made\CmsPackage\Content\Events\PageCreated;
use Made\CmsPackage\Content\Exceptions\InvalidPageSlug;
use Made\CmsPackage\Content\Exceptions\OverviewPageTaken;
use Made\CmsPackage\Content\Exceptions\PagePathTaken;
use Made\CmsPackage\Content\Exceptions\PagePathTooLong;
use Made\CmsPackage\Content\Exceptions\PageSlugTooLong;
use Made\CmsPackage\Content\Exceptions\ParentPageDeleted;
use Made\CmsPackage\Content\Exceptions\ParentPageNotFound;
use Made\CmsPackage\Content\Exceptions\UnknownPageType;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Route;
use Made\CmsPackage\Content\PageTypes\PageTypes;

final class CreatePage
{
    use AsAction;

    public function __construct(private readonly PageTypes $pageTypes) {}

    /**
     * Creates a draft with its address, last among the pages with the same parent and last in every menu it goes in.
     * A page of a type starts with the strips of its type in its draft; an ordinary page starts empty.
     *
     * @throws UnknownPageType
     * @throws OverviewPageTaken when another page lists the articles of the collection of the type
     * @throws ParentPageNotFound
     * @throws ParentPageDeleted
     * @throws InvalidPageSlug
     * @throws PageSlugTooLong
     * @throws PagePathTooLong
     * @throws PagePathTaken
     */
    public function handle(NewPage $new): Page
    {
        $type = $new->type === null ? null : $this->pageTypes->find($new->type);
        CheckOverviewType::run($new->type);
        $parent = FindParentPage::run($new->parentId);
        $slug = PageSlug::fromString(trim((string) $new->slug) !== '' ? (string) $new->slug : $new->title);
        $path = PagePath::fromString((string) $parent?->route?->path)->child($slug->value);

        if (! $path->fits()) {
            throw PagePathTooLong::at($path);
        }

        try {
            $page = DB::transaction(function () use ($new, $parent, $slug, $path, $type): Page {
                if (Route::query()->ofPages()->atPath($path)->exists()) {
                    throw PagePathTaken::at($path);
                }

                RemoveRedirectsAt::run([$path]);

                $last = Page::query()->inTree()->childrenOf($parent)->max('position');

                $page = Page::query()->make([
                    'parent_id' => $parent?->id,
                    'title' => trim($new->title),
                    'slug' => $slug->value,
                    'type' => $new->type,
                    'position' => is_numeric($last) ? (int) $last + 1 : 0,
                    'in_menu' => $new->inMenu,
                ]);
                $page->created_by = $new->editorId;
                NotePageEditor::run($page, $new->editorId);
                $page->save();
                $page->route()->create(['path' => $path->value]);
                SyncPageMenus::run($page, $new->menus);

                if ($type !== null) {
                    StartDraft::run($page, $type, $new->editorId);
                }

                return $page->load('route');
            });
        } catch (UniqueConstraintViolationException) {
            // Another request stored a page at the address after the check: the unique index of cms_routes is the
            // last guard, and the only one this transaction writes. Caught outside it, so it has been rolled back.
            throw PagePathTaken::at($path);
        }

        PageCreated::dispatch($page);

        return $page;
    }
}
