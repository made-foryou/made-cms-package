<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Collections;

use Illuminate\Container\Container;
use Made\CmsPackage\Content\Exceptions\InvalidCollection;
use Made\CmsPackage\Content\Exceptions\UnknownCollection;
use Made\CmsPackage\Content\PageTypes\PageTypes;
use Made\CmsPackage\Content\Strips\StripTypes;
use Made\CmsPackage\Support\ClassesInFolder;

/**
 * The catalogue of the collections the site defines, such as its news.
 *
 * Every definition is checked when the catalogue is built: as a page type against the strip types, and its overview
 * type against the page types. The CMS has one screen for a collection (Nieuws), so a site defines one at most.
 */
final class Collections
{
    /**
     * @var array<string, Collection>
     */
    private array $collections = [];

    /**
     * @param  list<Collection>  $collections
     */
    public function __construct(array $collections, PageTypes $pages, StripTypes $strips)
    {
        if (count($collections) > 1) {
            throw InvalidCollection::tooMany(array_map(static fn (Collection $collection): string => $collection::class, $collections));
        }

        foreach ($collections as $collection) {
            PageTypes::check($collection, $strips);

            if (! $pages->has($collection->overviewType())) {
                throw InvalidCollection::unknownOverviewType($collection::class, $collection->overviewType());
            }

            $this->collections[$collection->key()] = $collection;
        }
    }

    /**
     * Builds the catalogue from the collection classes in a folder and its sub-folders (PSR-4).
     */
    public static function discover(string $path, string $namespace, PageTypes $pages, StripTypes $strips): self
    {
        $container = Container::getInstance();

        return new self(array_map(
            static fn (string $class): Collection => $container->make($class),
            ClassesInFolder::find($path, $namespace, Collection::class),
        ), $pages, $strips);
    }

    /**
     * @return list<Collection>
     */
    public function all(): array
    {
        return array_values($this->collections);
    }

    /**
     * The collection of the site: a site defines at most one.
     */
    public function first(): ?Collection
    {
        return $this->all()[0] ?? null;
    }

    /**
     * The collection of the site, for code that cannot do without one (the news on the site).
     *
     * @throws UnknownCollection when the site defines none
     */
    public function firstOrFail(): Collection
    {
        return $this->first() ?? throw UnknownCollection::none();
    }

    public function has(string $key): bool
    {
        return isset($this->collections[$key]);
    }

    /**
     * @throws UnknownCollection
     */
    public function find(string $key): Collection
    {
        return $this->collections[$key] ?? throw UnknownCollection::key($key);
    }

    /**
     * The collection whose articles a page of this type lists; null for any other type.
     */
    public function ofOverviewType(string $type): ?Collection
    {
        foreach ($this->collections as $collection) {
            if ($collection->overviewType() === $type) {
                return $collection;
            }
        }

        return null;
    }
}
