<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Enums\StripPresence;

/**
 * A strip of a page as the picker of a link shows it to choose from (DescribeLinkTarget).
 */
final readonly class LinkTargetStrip
{
    /**
     * @param  string  $label  the name of its strip type
     * @param  string|null  $summary  the strip in a few words (StripType::summary()), null when it holds no text yet
     * @param  string  $anchor  the part of its address after "#" (AnchorStrips)
     * @param  StripPresence  $presence  whether a visitor finds it (LocateStrip)
     */
    public function __construct(
        public string $id,
        public string $label,
        public ?string $summary,
        public string $anchor,
        public StripPresence $presence,
    ) {}
}
