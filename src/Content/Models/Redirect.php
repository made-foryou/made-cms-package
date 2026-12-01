<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Made\CmsPackage\Content\Builders\RedirectBuilder;
use Made\CmsPackage\Content\Enums\RedirectOrigin;
use Made\CmsPackage\Content\Enums\RedirectType;
use Made\CmsPackage\Database\Factories\Content\RedirectFactory;

/**
 * An address of the site that sends its visitors on to a destination of Links. Its address is its row in cms_routes.
 *
 * @property int $id
 * @property int $link_id
 * @property RedirectType $type
 * @property RedirectOrigin $origin
 * @property int|null $from_page_id the page whose address it was (moved or removed); null when it came about otherwise
 * @property CarbonImmutable|null $ends_on the last day a temporary redirect works, null for no end
 * @property CarbonImmutable|null $last_used_at moved at most once a day
 * @property int|null $created_by
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property-read Route|null $route
 * @property-read Link|null $link
 * @property-read Page|null $fromPage
 *
 * @method static RedirectBuilder query()
 */
class Redirect extends Model
{
    /** @use HasFactory<RedirectFactory> */
    use HasFactory;

    protected $table = 'cms_redirects';

    protected $fillable = [
        'link_id',
        'type',
        'origin',
        'from_page_id',
        'ends_on',
        'last_used_at',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'link_id' => 'integer',
            'type' => RedirectType::class,
            'origin' => RedirectOrigin::class,
            'from_page_id' => 'integer',
            'ends_on' => 'immutable_date',
            'last_used_at' => 'immutable_datetime',
            'created_by' => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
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
     * @return BelongsTo<Link, $this>
     */
    public function link(): BelongsTo
    {
        return $this->belongsTo(Link::class, 'link_id');
    }

    /**
     * The page whose address it was, also once it is in the bin.
     *
     * @return BelongsTo<Page, $this>
     */
    public function fromPage(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'from_page_id')->withTrashed();
    }

    /**
     * @param  QueryBuilder  $query
     */
    public function newEloquentBuilder(mixed $query): RedirectBuilder
    {
        return new RedirectBuilder($query);
    }

    protected static function newFactory(): RedirectFactory
    {
        return RedirectFactory::new();
    }
}
