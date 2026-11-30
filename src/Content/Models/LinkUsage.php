<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Made\CmsPackage\Content\Builders\LinkUsageBuilder;
use Made\CmsPackage\Content\Enums\LinkTextSource;
use Made\CmsPackage\Content\Enums\UsageVersion;
use Made\CmsPackage\Database\Factories\Content\LinkUsageFactory;

/**
 * One place a link is on: a field of a strip in the draft or the published version of a page.
 *
 * @property int $id
 * @property int $link_id
 * @property int $page_id
 * @property UsageVersion $version
 * @property string $strip_id
 * @property string $strip_type the key of the strip type; it may no longer be in the catalogue
 * @property string $field the path of the link in the strip: "gaat_naar", "knop.link", or "kaarten.{id}.link" in an item of a list
 * @property string|null $text
 * @property LinkTextSource $text_source
 * @property bool $deviates whether the place differs from the default of its destination
 * @property-read Link|null $link
 * @property-read Page|null $page
 *
 * @method static LinkUsageBuilder query()
 */
class LinkUsage extends Model
{
    /** @use HasFactory<LinkUsageFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $table = 'cms_link_usages';

    protected $fillable = [
        'link_id',
        'page_id',
        'version',
        'strip_id',
        'strip_type',
        'field',
        'text',
        'text_source',
        'deviates',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'link_id' => 'integer',
            'page_id' => 'integer',
            'version' => UsageVersion::class,
            'text_source' => LinkTextSource::class,
            'deviates' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Link, $this>
     */
    public function link(): BelongsTo
    {
        return $this->belongsTo(Link::class, 'link_id');
    }

    /**
     * The page the place is on, also when it is deleted: a deleted page keeps its places until it is pruned.
     *
     * @return BelongsTo<Page, $this>
     */
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'page_id')->withTrashed();
    }

    /**
     * @param  QueryBuilder  $query
     */
    public function newEloquentBuilder(mixed $query): LinkUsageBuilder
    {
        return new LinkUsageBuilder($query);
    }

    protected static function newFactory(): LinkUsageFactory
    {
        return LinkUsageFactory::new();
    }
}
