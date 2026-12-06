<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Made\CmsPackage\Content\Builders\TagBuilder;
use Made\CmsPackage\Database\Factories\Content\TagFactory;

/**
 * A label an editor gives pages to find them back, in the CMS only.
 *
 * @property int $id
 * @property string $name the name as an editor first typed it
 * @property string $key what makes two names one tag (TagName::key())
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @method static TagBuilder query()
 */
class Tag extends Model
{
    /** @use HasFactory<TagFactory> */
    use HasFactory;

    protected $table = 'cms_tags';

    protected $fillable = [
        'name',
        'key',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return HasMany<PageTag, $this>
     */
    public function pageTags(): HasMany
    {
        return $this->hasMany(PageTag::class, 'tag_id');
    }

    /**
     * @param  QueryBuilder  $query
     */
    public function newEloquentBuilder(mixed $query): TagBuilder
    {
        return new TagBuilder($query);
    }

    protected static function newFactory(): TagFactory
    {
        return TagFactory::new();
    }
}
