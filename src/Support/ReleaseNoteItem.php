<?php

declare(strict_types=1);

namespace Made\CmsPackage\Support;

/**
 * Something new in a version: what it is, a line about it and the screen where it is (the value of a Screen of
 * Access), null when it has no place of its own.
 */
final readonly class ReleaseNoteItem
{
    public function __construct(
        public string $title,
        public string $text,
        public ?string $screen,
    ) {}
}
