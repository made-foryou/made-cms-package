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
 * moment in the timezone of the app and its photo. It has no address to link to: that answers 404 until the moment.
 * The id is there to tell the articles apart in a list, never to show.
 *
 * @phpstan-import-type RenderedImage from MediaFile
 *
 * @phpstan-type PlannedArticleArray array{id: int, title: string, date: string, photo: RenderedImage|null}
 *
 * @implements Arrayable<string, mixed>
 */
final readonly class PlannedArticle implements Arrayable, JsonSerializable
{
    /**
     * @param  RenderedImage|null  $photo
     */
    public function __construct(
        public int $id,
        public string $title,
        public CarbonImmutable $date,
        public ?array $photo,
    ) {}

    /**
     * Every planned article visitors may see coming, the first moment first.
     *
     * @return list<self>
     *
     * @throws UnknownCollection when the site defines no collection
     * @throws MediaDiskNotUsable when an article has a photo and the media disk gives no url a visitor can open
     */
    public static function all(): array
    {
        return array_map(fn (PlannedArticleDescription $article): self => new self(
            id: $article->id,
            title: $article->title,
            date: Day::local($article->publishAt),
            photo: $article->photo,
        ), ListPlannedArticles::run(app(Collections::class)->firstOrFail()));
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
