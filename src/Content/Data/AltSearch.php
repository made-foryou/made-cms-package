<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Enums\AltFilter;

/**
 * What the screen Alt-teksten is asked for (OpenAltOverview): the round, the image open in it and the images put in
 * order this round. Never refused: what it does not know is left out.
 */
final readonly class AltSearch
{
    /**
     * The most images a round counts as done; more is no number an address of the screen holds.
     */
    public const int MAX_DONE = 100_000;

    public function __construct(
        public ?AltFilter $filter = null,
        public ?int $fileId = null,
        public int $done = 0,
    ) {}
}
