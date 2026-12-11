<?php

declare(strict_types=1);

namespace Made\CmsPackage\Database\Factories\Content;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Data\Strip;
use Made\CmsPackage\Content\Data\TagName;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Models\Category;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\MenuItem;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\PageTag;
use Made\CmsPackage\Content\Models\Tag;

/**
 * @extends Factory<Page>
 *
 * @phpstan-import-type StoredStrip from Strip
 */
final class PageFactory extends Factory
{
    protected $model = Page::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->sentence(3);

        return [
            'parent_id' => null,
            'title' => $title,
            'slug' => Str::slug($title),
            'position' => 0,
            'in_menu' => true,
            'hidden' => false,
            'meta_title' => null,
            'meta_description' => null,
            'in_sitemap' => true,
            'indexable' => true,
            'share_image_id' => null,
            'status' => PageStatus::Draft,
            'strips' => [],
            'draft_strips' => null,
            'published_at' => null,
        ];
    }

    public function published(): self
    {
        return $this->state(fn (): array => [
            'status' => PageStatus::Published,
            'published_at' => now(),
        ]);
    }

    /**
     * Puts the page under a parent; give it its address with at() as well.
     */
    public function under(Page $parent): self
    {
        return $this->state(fn (): array => ['parent_id' => $parent->id]);
    }

    /**
     * Makes the page an article of a collection under its overview page, outside the menu; give it its address with
     * at() as well, under the address of the overview page.
     */
    public function article(Page $overview, string $collection = 'nieuws'): self
    {
        return $this->state(fn (): array => ['parent_id' => $overview->id, 'collection' => $collection, 'in_menu' => false]);
    }

    public function atPosition(int $position): self
    {
        return $this->state(fn (): array => ['position' => $position]);
    }

    public function inMenu(bool $inMenu = true): self
    {
        return $this->state(fn (): array => ['in_menu' => $inMenu]);
    }

    /**
     * Puts the page in a menu the site names next to the main menu, at a place there.
     */
    public function inOtherMenu(string $menu, int $position = 0): self
    {
        return $this->afterCreating(function (Page $page) use ($menu, $position): void {
            MenuItem::factory()->for($page)->create(['menu' => $menu, 'position' => $position]);
        });
    }

    /**
     * Gives the page tags: a tag itself, or a name that becomes a tag (the tag of that name when there is one).
     */
    public function withTags(Tag|string ...$tags): self
    {
        return $this->afterCreating(function (Page $page) use ($tags): void {
            foreach ($tags as $tag) {
                $tag = is_string($tag) ? (Tag::query()->named(TagName::fromString($tag))->first() ?? Tag::factory()->named($tag)->create()) : $tag;
                PageTag::factory()->for($page)->for($tag)->create();
            }
        });
    }

    /**
     * Hides the page from visitors: only its address reaches it, outside the menu, the sitemap and Google.
     */
    public function hidden(): self
    {
        return $this->state(fn (): array => ['hidden' => true]);
    }

    /**
     * Gives the page a title and a description in Google of its own.
     */
    public function withMeta(?string $title, ?string $description = null): self
    {
        return $this->state(fn (): array => ['meta_title' => $title, 'meta_description' => $description]);
    }

    /**
     * Keeps the page out of Google: noindex.
     */
    public function noindex(): self
    {
        return $this->state(fn (): array => ['indexable' => false]);
    }

    /**
     * Gives the page a share image of its own; the place in cms_media_usages follows from SyncMediaUsage.
     */
    public function withShareImage(Media|int $media): self
    {
        return $this->state(fn (): array => ['share_image_id' => $media instanceof Media ? $media->id : $media]);
    }

    /**
     * Gives an article its photo; run SyncMediaUsage for its place, as SetPageShareImage does for the share image.
     */
    public function withPhoto(Media|int $media): self
    {
        return $this->state(fn (): array => ['photo_id' => $media instanceof Media ? $media->id : $media]);
    }

    /**
     * Gives an article its author, shown to visitors or not.
     */
    public function byAuthor(Editor|int $author, bool $shown = true): self
    {
        return $this->state(fn (): array => [
            'author_id' => $author instanceof Editor ? $author->id : $author,
            'author_shown' => $shown,
        ]);
    }

    /**
     * Gives an article the moment it appeared, as its first publication does (PutDraftLive).
     */
    public function datedAt(CarbonInterface $moment): self
    {
        return $this->state(fn (): array => ['dated_at' => $moment]);
    }

    /**
     * Puts an article at the top of the overview of the site, as SetArticleFeatured does.
     */
    public function featured(): self
    {
        return $this->state(fn (): array => ['featured' => true]);
    }

    public function inCategory(Category $category): self
    {
        return $this->state(fn (): array => ['category_id' => $category->id]);
    }

    public function outOfSitemap(): self
    {
        return $this->state(fn (): array => ['in_sitemap' => false]);
    }

    /**
     * Deletes the page at a moment. A deleted page has no address, so never combine this with at().
     */
    public function deletedAt(CarbonInterface $moment): self
    {
        return $this->state(fn (): array => ['deleted_at' => $moment]);
    }

    /**
     * Gives the page its address on the site, e.g. "/" or "/over-ons/team".
     */
    public function at(string $path): self
    {
        return $this->has(RouteFactory::new()->at($path), 'route');
    }

    /**
     * @param  list<StoredStrip>  $strips  the published strips in their stored form
     */
    public function withStrips(array $strips): self
    {
        return $this->state(fn (): array => ['strips' => $strips]);
    }

    /**
     * @param  list<StoredStrip>  $strips  the draft strips in their stored form
     */
    public function withDraft(array $strips): self
    {
        return $this->state(fn (): array => ['draft_strips' => $strips, 'draft_started_at' => now()]);
    }

    /**
     * Plans the publication of the page at a moment, by an editor or by nobody known.
     */
    public function scheduledAt(CarbonInterface $moment, Editor|int|null $by = null): self
    {
        return $this->state(fn (): array => [
            'publish_at' => $moment,
            'scheduled_by' => $by instanceof Editor ? $by->id : $by,
        ]);
    }

    /**
     * Notes that a strip stopped the publication planned at a moment.
     */
    public function publicationFailedAt(CarbonInterface $moment): self
    {
        return $this->state(fn (): array => ['publish_failed_at' => $moment]);
    }

    /**
     * Lets the draft of the page begin at a moment; combine it with withDraft().
     */
    public function draftSince(CarbonInterface $moment): self
    {
        return $this->state(fn (): array => ['draft_started_at' => $moment]);
    }
}
