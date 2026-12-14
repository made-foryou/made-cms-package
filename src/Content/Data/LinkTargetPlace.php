<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * A place on another page where a destination stands, with the text of the link there; null when the place has no
 * text of its own.
 */
final readonly class LinkTargetPlace
{
    public function __construct(
        public int $pageId,
        public string $pageTitle,
        public ?string $text,
    ) {}
}
