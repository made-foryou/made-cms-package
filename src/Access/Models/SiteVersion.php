<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Made\CmsPackage\Access\Builders\SiteVersionBuilder;
use Made\CmsPackage\Database\Factories\Access\SiteVersionFactory;

/**
 * A version of the CMS this site ran, with the moment it first did (NoteSiteVersion).
 *
 * @property int $id
 * @property string $version
 * @property CarbonImmutable $first_ran_at
 *
 * @method static SiteVersionBuilder query()
 */
class SiteVersion extends Model
{
    /** @use HasFactory<SiteVersionFactory> */
    use HasFactory;

    protected $table = 'cms_site_versions';

    public $timestamps = false;

    protected $fillable = [
        'version',
        'first_ran_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'first_ran_at' => 'immutable_datetime',
        ];
    }

    /**
     * @param  QueryBuilder  $query
     */
    public function newEloquentBuilder(mixed $query): SiteVersionBuilder
    {
        return new SiteVersionBuilder($query);
    }

    protected static function newFactory(): SiteVersionFactory
    {
        return SiteVersionFactory::new();
    }
}
