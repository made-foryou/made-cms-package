<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Carbon\CarbonImmutable;

/**
 * An address an editor ignored that still has no page or redirect, with how often it was asked for since the day it
 * was ignored.
 */
final readonly class IgnoredDoor
{
    public function __construct(
        public int $id,
        public PagePath $path,
        public CarbonImmutable $ignoredAt,
        public int $hitsSince,
    ) {}
}
