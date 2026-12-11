<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * What checking the svgs of the media library again found (CheckStoredSvgs). Each refused svg comes with the reason
 * of the check (SvgRefusal), or missing when its file is not on the media disk.
 */
final readonly class CheckedSvgs
{
    /**
     * @param  int  $checked  the svgs of the library
     * @param  list<array{id: int, name: string, reason: 'missing'|'svg_encoding'|'svg_unsafe'|'unreadable'}>  $refused
     */
    public function __construct(
        public int $checked,
        public array $refused,
    ) {}
}
