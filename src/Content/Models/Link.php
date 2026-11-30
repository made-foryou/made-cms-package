<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Made\CmsPackage\Content\Builders\LinkBuilder;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Database\Factories\Content\LinkFactory;

/**
 * A destination of links on the site, stored once (ResolveLink): a page, an address, an email or a phone number, with
 * the default of every place that links there.
 *
 * @property int $id
 * @property LinkKind $kind
 * @property string $target_key the sha256 of the destination in its normalised form (LinkTarget::key())
 * @property int|null $page_id null for another kind, or once the page is removed for good
 * @property string|null $url
 * @property string|null $email
 * @property string|null $subject
 * @property string|null $phone "+" and digits
 * @property bool $new_tab
 * @property bool $nofollow
 * @property bool $sponsored
 * @property bool $ugc
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property-read Page|null $page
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
            'new_tab' => 'boolean',
            'nofollow' => 'boolean',
            'sponsored' => 'boolean',
            'ugc' => 'boolean',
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
