<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Data;

/**
 * An editor to choose on a screen, such as the writer of an article: with whether a role grants them the screen, false
 * only for the one kept because they were chosen before.
 */
final readonly class ScreenEditor
{
    public function __construct(
        public int $id,
        public string $name,
        public bool $opensScreen,
    ) {}
}
