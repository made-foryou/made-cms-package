<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Models\Page;

/**
 * The page or article a link goes to: its id, its title as stored, its address (null while it is in the bin) and
 * whether it is an article of a collection.
 */
final readonly class LinkTargetPage
{
    public function __construct(
        public int $id,
        public string $title,
        public ?PagePath $path,
        public bool $article,
    ) {}

    public static function of(Page $page): self
    {
        return new self(
            id: $page->id,
            title: $page->title,
            path: $page->route === null ? null : PagePath::fromString($page->route->path),
            article: $page->collection !== null,
        );
    }
}
