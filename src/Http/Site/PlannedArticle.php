<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Site;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Support\Arrayable;
use JsonSerializable;
use Made\CmsPackage\Content\Actions\ListPlannedArticles;
use Made\CmsPackage\Content\Collections\Collections;
use Made\CmsPackage\Content\Data\MediaFile;
use Made\CmsPackage\Content\Data\PlannedArticleDescription;
use Made\CmsPackage\Content\Exceptions\MediaDiskNotUsable;
use Made\CmsPackage\Content\Exceptions\UnknownCollection;
use Made\CmsPackage\Http\Cms\Day;

/**
 * An article that is planned to appear, as the site may show it as "binnenkort" (ListPlannedArticles): its title, the
 * moment in the timezone of the app, its photo and its category, as Article gives it. It has no address to link to:
 * that answers 404 until the moment. The id is there to tell the articles apart in a list, never to show.
 *
 * @phpstan-import-type RenderedImage from MediaFile
 * @phpstan-import-type CategoryLink from CategoryAddress
 *
 * @phpstan-type PlannedArticleArray array{id: int, title: string, date: string, photo: RenderedImage|null, category: CategoryLink|null}
 *
 * @implements Arrayable<string, mixed>
 */
final readonly class PlannedArticle implements Arrayable, JsonSerializable
{
    /**
     * @param  RenderedImage|null  $photo
     * @param  CategoryLink|null  $category
     */
    public function __construct(
        public int $id,
        public string $title,
        public CarbonImmutable $date,
        public ?array $photo,
        public ?array $category,
    ) {}

    /**
     * Every planned article visitors may see coming, the first moment first; only those of the category in the address
     * (?categorie=), as Article::paginate() does, where one that is not there filters nothing.
     *
     * @return list<self>
     *
     * @throws UnknownCollection when the site defines no collection
     * @throws MediaDiskNotUsable when an article has a photo and the media disk gives no url a visitor can open
     */
    public static function all(): array
    {
        $collection = app(Collections::class)->firstOrFail();
        $planned = ListPlannedArticles::run($collection, CategoryAddress::requested());
        $overview = array_filter($planned, fn (PlannedArticleDescription $article): bool => $article->category !== null) === []
            ? null
            : CategoryAddress::overview($collection);

        return array_map(fn (PlannedArticleDescription $article): self => new self(
            id: $article->id,
            title: $article->title,
            date: Day::local($article->publishAt),
            photo: $article->photo,
            category: CategoryAddress::link($article->category, $overview),
        ), $planned);
    }

    /**
     * @return PlannedArticleArray
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'date' => $this->date->toIso8601String(),
            'photo' => $this->photo,
            'category' => $this->category,
        ];
    }

    /**
     * @return PlannedArticleArray
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
