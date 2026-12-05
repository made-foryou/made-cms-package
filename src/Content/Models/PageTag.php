<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Made\CmsPackage\Content\Builders\PageTagBuilder;
use Made\CmsPackage\Database\Factories\Content\PageTagFactory;

/**
 * A tag of a page.
 *
 * @property int $id
 * @property int $page_id
 * @property int $tag_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Page|null $page
 * @property-read Tag|null $tag
 *
 * @method static PageTagBuilder query()
 */
class PageTag extends Model
{
    /** @use HasFactory<PageTagFactory> */
    use HasFactory;

    protected $table = 'cms_page_tags';

    protected $fillable = [
        'page_id',
        'tag_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'page_id' => 'integer',
            'tag_id' => 'integer',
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
     * @return BelongsTo<Tag, $this>
     */
    public function tag(): BelongsTo
    {
        return $this->belongsTo(Tag::class, 'tag_id');
    }

    /**
     * @param  QueryBuilder  $query
     */
    public function newEloquentBuilder(mixed $query): PageTagBuilder
    {
        return new PageTagBuilder($query);
    }

    protected static function newFactory(): PageTagFactory
    {
        return PageTagFactory::new();
    }
}
