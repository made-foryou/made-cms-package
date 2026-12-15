<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * The document of the media library a destination goes to, as the picker of a link names it: by its name, the
 * extension of the file a visitor opens, its size in bytes and the folder it is in. Never its place on the disk.
 */
final readonly class LinkTargetFile
{
    public function __construct(
        public int $id,
        public string $name,
        public string $extension,
        public int $size,
        public ?string $folder,
    ) {}
}
