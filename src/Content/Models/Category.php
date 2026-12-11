<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Made\CmsPackage\Content\Builders\CategoryBuilder;
use Made\CmsPackage\Database\Factories\Content\CategoryFactory;

/**
 * A category of the articles of a collection, such as Clubnieuws or Jeugd: an article has one or none.
 *
 * @property int $id
 * @property string $collection the key of the collection whose articles it sorts
 * @property string $name the name as an editor typed it last
 * @property string $name_key what makes two names one category (CategoryName::key())
 * @property string $slug the key in an address of the site, made from the first name and kept when it is renamed
 * @property int $position the place in the order of the editor, 0 for the first
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @method static CategoryBuilder query()
 */
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    protected $table = 'cms_categories';

    protected $fillable = [
        'collection',
        'name',
        'name_key',
        'slug',
        'position',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return HasMany<Page, $this>
     */
    public function articles(): HasMany
    {
        return $this->hasMany(Page::class, 'category_id');
    }

    /**
     * @param  QueryBuilder  $query
     */
    public function newEloquentBuilder(mixed $query): CategoryBuilder
    {
        return new CategoryBuilder($query);
    }

    protected static function newFactory(): CategoryFactory
    {
        return CategoryFactory::new();
    }
}
