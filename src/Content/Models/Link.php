<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Made\CmsPackage\Content\Builders\LinkBuilder;
use Made\CmsPackage\Content\Enums\LinkCheckStatus;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\LinkProblem;
use Made\CmsPackage\Database\Factories\Content\LinkFactory;

/**
 * A destination of links on the site, stored once (ResolveLink): a page, an address, an email, a phone number or a document, with
 * the default of every place that links there.
 *
 * @property int $id
 * @property LinkKind $kind
 * @property string $target_key the sha256 of the destination in its normalised form (LinkTarget::key())
 * @property int|null $page_id null for another kind, or once the page is removed for good
 * @property string|null $strip_id the strip on the page of page_id a strip destination lands on; null for another kind
 * @property int|null $media_id null for another kind, or once the file left the library
 * @property string|null $url
 * @property string|null $email
 * @property string|null $subject
 * @property string|null $phone "+" and digits
 * @property bool $new_tab
 * @property bool $nofollow
 * @property bool $sponsored
 * @property bool $ugc
 * @property LinkCheckStatus|null $check_status what the last check of an address found, null while never checked
 * @property LinkProblem|null $check_reason why it did not work
 * @property int|null $http_status
 * @property int|null $response_ms
 * @property int $check_failures how many checks in a row found it broken
 * @property CarbonImmutable|null $checked_at
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property-read Page|null $page
 * @property-read Media|null $media
 * @property-read Collection<int, LinkUsage> $usages
 * @property-read Collection<int, Redirect> $redirects
 *
 * @method static LinkBuilder query()
 */
class Link extends Model
{
    /** @use HasFactory<LinkFactory> */
    use HasFactory;

    protected $table = 'cms_links';

    protected $fillable = [
        'kind',
        'target_key',
        'page_id',
        'strip_id',
        'media_id',
        'url',
        'email',
        'subject',
        'phone',
        'new_tab',
        'nofollow',
        'sponsored',
        'ugc',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => LinkKind::class,
            'page_id' => 'integer',
            'media_id' => 'integer',
            'new_tab' => 'boolean',
            'nofollow' => 'boolean',
            'sponsored' => 'boolean',
            'ugc' => 'boolean',
            'check_status' => LinkCheckStatus::class,
            'check_reason' => LinkProblem::class,
            'http_status' => 'integer',
            'response_ms' => 'integer',
            'check_failures' => 'integer',
            'checked_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Page, $this>
     */
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'page_id');
    }

    /**
     * The document of the media library it goes to.
     *
     * @return BelongsTo<Media, $this>
     */
    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'media_id');
    }

    /**
     * The places on pages that link here, in either version.
     *
     * @return HasMany<LinkUsage, $this>
     */
    public function usages(): HasMany
    {
        return $this->hasMany(LinkUsage::class, 'link_id');
    }

    /**
     * The redirects that send their visitors here.
     *
     * @return HasMany<Redirect, $this>
     */
    public function redirects(): HasMany
    {
        return $this->hasMany(Redirect::class, 'link_id');
    }

    /**
     * @param  QueryBuilder  $query
     */
    public function newEloquentBuilder(mixed $query): LinkBuilder
    {
        return new LinkBuilder($query);
    }

    protected static function newFactory(): LinkFactory
    {
        return LinkFactory::new();
    }
}
