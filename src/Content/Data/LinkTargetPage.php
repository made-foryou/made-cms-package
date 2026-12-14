<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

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
}
