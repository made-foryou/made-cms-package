<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Made\CmsPackage\Content\Builders\PageBuilder;
use Made\CmsPackage\Content\Data\Strip;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Database\Factories\Content\PageFactory;

/**
 * A page of the site that editors manage.
 *
 * @phpstan-import-type StoredStrip from Strip
 *
 * @property int $id
 * @property int|null $parent_id the page this page lies under; null for a page at the top
 * @property string $title
 * @property string $slug the last segment of the address
 * @property string|null $type the key of its page type (PageType); null for an ordinary page
 * @property string|null $collection the key of the collection of an article (Collection), which hangs under its overview page outside the tree; null for a page of the tree
 * @property int|null $author_id the editor who wrote an article; null for a page of the tree, or when the editor is gone
 * @property bool $author_shown whether visitors see the name of the author of an article
 * @property CarbonImmutable|null $dated_at the date of an article: its first publication gives it (PutDraftLive), an editor may move it to an earlier day (ChangeArticleDate), and it stays when the article is taken off the site; null until then and for a page of the tree
 * @property bool $featured whether an article stands at the top of the overview of the site, above newer articles (SetArticleFeatured); it holds at once and stays when the article is taken off the site or deleted
 * @property string|null $summary one or two sentences of an article for the list of articles (ArticleSummary); null for none
 * @property int|null $photo_id the file of the media library an article shows as its photo; null for none
 * @property int|null $category_id the one category of an article (Category); null for none and for a page of the tree
 * @property int $position the place among the pages with the same parent, 0 for the first
 * @property bool $in_menu
 * @property bool $hidden whether visitors only reach the page through its address, outside the menu, the sitemap and Google
 * @property string|null $meta_title the whole title in Google; null gives the name of the page with the site name
 * @property string|null $meta_description the description in Google; null lets Google take a piece of the page
 * @property bool $in_sitemap whether the sitemap of the site lists the page
 * @property bool $indexable whether Google may show the page; off is noindex
 * @property int|null $share_image_id the file of the media library a shared link to the page shows; null for the default of the site
 * @property PageStatus $status
 * @property list<StoredStrip> $strips the published strips, in order
 * @property list<StoredStrip>|null $draft_strips the draft editors work on; null when there is none
 * @property array<string, string>|null $strip_anchors the anchor of every strip of both versions by its id, as fixed
 *                                                     (AnchorStrips); null until the page first changes
 * @property CarbonImmutable|null $draft_started_at when the draft that is there now began; null without a draft (ChangeDraft)
 * @property CarbonImmutable|null $published_at
 * @property CarbonImmutable|null $publish_at the moment the draft goes live by itself; null when nothing is planned
 * @property int|null $scheduled_by the editor who planned the publication; null without one or when that is not known
 * @property CarbonImmutable|null $publish_failed_at the moment of a planned publication a strip stopped; null when none did
 * @property-read Route|null $route the address of the page on the site
 * @property-read Page|null $parent
 * @property-read Collection<int, Page> $children
 * @property-read Collection<int, PageVersion> $versions
 * @property-read Collection<int, MenuItem> $menuItems
 * @property-read Collection<int, MediaUsage> $mediaUsages
 * @property-read Collection<int, MediaUsage> $usagesWithoutAlt
 * @property-read Collection<int, LinkUsage> $linkUsages
 * @property-read Collection<int, LinkUsage> $linkPlaces
 * @property CarbonImmutable|null $created_at
 * @property int|null $created_by the editor who created the page (CreatePage); null when that is not known
 * @property CarbonImmutable|null $updated_at
 * @property int|null $updated_by the editor who changed the page last, when it moved updated_at; null when that is not known
 * @property CarbonImmutable|null $deleted_at when the page was deleted; it can be restored until it is pruned
 *
 * @method static PageBuilder query()
 */
class Page extends Model
{
    /** @use HasFactory<PageFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $table = 'cms_pages';

    protected $fillable = [
        'parent_id',
        'title',
        'slug',
        'type',
        'collection',
        'author_id',
        'author_shown',
        'summary',
        'photo_id',
        'category_id',
        'position',
        'in_menu',
        'hidden',
        'meta_title',
        'meta_description',
        'in_sitemap',
        'indexable',
        'share_image_id',
        'status',
        'strips',
        'draft_strips',
        'published_at',
    ];

    protected $attributes = [
        'status' => 'draft',
        'strips' => '[]',
        'position' => 0,
        'in_menu' => true,
        'hidden' => false,
        'in_sitemap' => true,
        'indexable' => true,
        'author_shown' => true,
        'featured' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'parent_id' => 'integer',
            'position' => 'integer',
            'in_menu' => 'boolean',
            'hidden' => 'boolean',
            'in_sitemap' => 'boolean',
            'indexable' => 'boolean',
            'share_image_id' => 'integer',
            'author_id' => 'integer',
            'author_shown' => 'boolean',
            'featured' => 'boolean',
            'photo_id' => 'integer',
            'created_by' => 'integer',
            'updated_by' => 'integer',
            'scheduled_by' => 'integer',
            'status' => PageStatus::class,
            'strips' => 'array',
            'draft_strips' => 'array',
            'strip_anchors' => 'array',
            'draft_started_at' => 'immutable_datetime',
            'dated_at' => 'immutable_datetime',
            'published_at' => 'immutable_datetime',
            'publish_at' => 'immutable_datetime',
            'publish_failed_at' => 'immutable_datetime',
            'deleted_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return MorphOne<Route, $this>
     */
    public function route(): MorphOne
    {
        return $this->morphOne(Route::class, 'routable');
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    /**
     * @return BelongsTo<Page, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'parent_id');
    }

    /**
     * @return HasMany<Page, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(Page::class, 'parent_id');
    }

    /**
     * Every publication the page keeps (PutDraftLive), the newest the one visitors see.
     *
     * @return HasMany<PageVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(PageVersion::class, 'page_id');
    }

    /**
     * The places of the page in the menus the site names next to the main menu.
     *
     * @return HasMany<MenuItem, $this>
     */
    public function menuItems(): HasMany
    {
        return $this->hasMany(MenuItem::class, 'page_id');
    }

    /**
     * The tags of the page, labels in the CMS only.
     *
     * @return HasMany<PageTag, $this>
     */
    public function pageTags(): HasMany
    {
        return $this->hasMany(PageTag::class, 'page_id');
    }

    /**
     * The places of files on the page, in every version (SyncMediaUsage).
     *
     * @return HasMany<MediaUsage, $this>
     */
    public function mediaUsages(): HasMany
    {
        return $this->hasMany(MediaUsage::class, 'page_id');
    }

    /**
     * The places of files on the page that need an alt text and have none, in every version: a list of pages loads
     * them at once for what asks for attention.
     *
     * @return HasMany<MediaUsage, $this>
     */
    public function usagesWithoutAlt(): HasMany
    {
        return $this->mediaUsages()->withoutAlt();
    }

    /**
     * The places of links on the page, in every version (SyncLinkUsage).
     *
     * @return HasMany<LinkUsage, $this>
     */
    public function linkUsages(): HasMany
    {
        return $this->hasMany(LinkUsage::class, 'page_id');
    }

    /**
     * The places of links on the page with their destinations and the pages of those, in the bin too: what a list of
     * pages loads at once for a broken link (LinkStanding).
     *
     * @return HasMany<LinkUsage, $this>
     */
    public function linkPlaces(): HasMany
    {
        return $this->linkUsages()->withDestinations();
    }

    /**
     * @param  QueryBuilder  $query
     */
    public function newEloquentBuilder(mixed $query): PageBuilder
    {
        return new PageBuilder($query);
    }

    protected static function newFactory(): PageFactory
    {
        return PageFactory::new();
    }
}
