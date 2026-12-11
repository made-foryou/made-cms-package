<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Site;

use Illuminate\Contracts\Support\Arrayable;
use JsonSerializable;
use Made\CmsPackage\Content\Actions\ListSiteCategories;
use Made\CmsPackage\Content\Collections\Collections;
use Made\CmsPackage\Content\Data\CategorySummary;
use Made\CmsPackage\Content\Exceptions\UnknownCollection;

/**
 * A category of the articles as the site shows it, to filter the list on (ListSiteCategories): its key in the address,
 * its name, the address of the overview page filtered on it (null while visitors cannot open that page), whether the
 * address of the request filters on it, and the articles visitors see in it. A view prints it, an Inertia page gets
 * toArray() (or the json of it).
 *
 * @phpstan-type CategoryArray array{key: string, name: string, href: string|null, current: bool, articles: int}
 *
 * @implements Arrayable<string, mixed>
 */
final readonly class Category implements Arrayable, JsonSerializable
{
    public function __construct(
        public string $key,
        public string $name,
        public ?string $href,
        public bool $current,
        public int $articles,
    ) {}

    /**
     * Every category in the order of the editor, also one without articles: the site decides whether it shows it.
     *
     * @return list<self>
     *
     * @throws UnknownCollection when the site defines no collection
     */
    public static function all(): array
    {
        $collection = app(Collections::class)->firstOrFail();
        $categories = ListSiteCategories::run($collection);

        if ($categories === []) {
            return [];
        }

        $overview = CategoryAddress::overview($collection);
        $requested = CategoryAddress::requested();

        return array_map(fn (CategorySummary $category): self => new self(
            key: $category->slug,
            name: $category->name,
            href: CategoryAddress::filtered($overview, $category->slug),
            current: $category->slug === $requested,
            articles: $category->articles,
        ), $categories);
    }

    /**
     * @return CategoryArray
     */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'name' => $this->name,
            'href' => $this->href,
            'current' => $this->current,
            'articles' => $this->articles,
        ];
    }

    /**
     * @return CategoryArray
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
