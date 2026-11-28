<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Made\CmsPackage\Content\Builders\CmsRobotsRuleBuilder;
use Made\CmsPackage\Database\Factories\Content\CmsRobotsRuleFactory;

/**
 * A Disallow rule of robots.txt an editor set in the CMS. The rules of the developer live in config; robots.txt and
 * the sitemap read both through ListRobotsRules.
 *
 * @property int $id
 * @property string $user_agent the robot it is for, "*" for every robot
 * @property string $path the pattern of the paths, with * and $ as Google reads them
 * @property string|null $note
 * @property int|null $created_by
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 *
 * @method static CmsRobotsRuleBuilder query()
 */
class CmsRobotsRule extends Model
{
    /** @use HasFactory<CmsRobotsRuleFactory> */
    use HasFactory;

    protected $table = 'cms_robots_rules';

    protected $fillable = [
        'user_agent',
        'path',
        'note',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_by' => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /**
     * @param  QueryBuilder  $query
     */
    public function newEloquentBuilder(mixed $query): CmsRobotsRuleBuilder
    {
        return new CmsRobotsRuleBuilder($query);
    }

    protected static function newFactory(): CmsRobotsRuleFactory
    {
        return CmsRobotsRuleFactory::new();
    }
}
