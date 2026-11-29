<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * Where an open image stands in the round of the screen Alt-teksten: "Afbeelding 3 van 12".
 */
final readonly class AltRoundPlace
{
    /**
     * @param  int  $position  the images put in order this round, those passed by and this one
     * @param  int  $total  the images put in order this round and those that are left
     * @param  int  $done  the images put in order this round; 0 in a round to look over, which no image leaves
     * @param  int|null  $next  the next image of the round, null when this is the last
     */
    public function __construct(
        public int $position,
        public int $total,
        public int $done,
        public ?int $next,
    ) {}

    /**
     * The images that are left, this one included.
     */
    public function left(): int
    {
        return $this->total - $this->done;
    }
}
