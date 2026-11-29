<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * What an editor gives an image on the screen Alt-teksten: an alt text, or that it is decorative, which wins.
 */
final readonly class ImageDescription
{
    /**
     * @param  string|null  $alt  the alt text as typed; a blank one takes it away
     * @param  bool  $decorative  left without an alt text on purpose
     */
    public function __construct(
        public ?string $alt,
        public bool $decorative = false,
    ) {}
}
