<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * The dead doors of the window of RateNotFoundPath, the urgent and the most visited first, without proposals: those
 * an editor may act on, and apart those only bots tried, which nothing counts.
 */
final readonly class NotFoundDoors
{
    /**
     * @param  list<NotFoundDoor>  $doors  where a person or Google came
     * @param  list<NotFoundDoor>  $botDoors  where only bots came
     */
    public function __construct(
        public array $doors,
        public array $botDoors,
    ) {}
}
