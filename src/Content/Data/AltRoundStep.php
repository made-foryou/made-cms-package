<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Enums\AltFilter;
use Made\CmsPackage\Content\Enums\AltStanding;

/**
 * What saving an image on the screen Alt-teksten did to its round (DescribeImageInRound).
 */
final readonly class AltRoundStep
{
    /**
     * @param  AltFilter  $filter  the round it was saved in
     * @param  AltStanding  $standing  how its alt text stands now it is saved
     * @param  bool  $inRound  the image was in the round before it was saved
     * @param  bool  $settled  saving put a work image in order, so it left the round
     * @param  int|null  $next  the next image of the round; null at the end of the round or for an image that was not
     *                          in it
     */
    public function __construct(
        public AltFilter $filter,
        public AltStanding $standing,
        public bool $inRound,
        public bool $settled,
        public ?int $next,
    ) {}
}
