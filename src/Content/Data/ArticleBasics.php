<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * What an article is and where it stands: its title, its address (null makes it from the title), its author, an
 * editor whose name visitors see or not, and its category (null for none).
 */
final readonly class ArticleBasics
{
    public function __construct(
        public string $title,
        public ?string $slug,
        public ?int $authorId,
        public bool $authorShown,
        public ?int $categoryId = null,
        public ?int $editorId = null,
    ) {}
}
