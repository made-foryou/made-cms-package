<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Models\Media;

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

    /**
     * Of a document loaded with its folder; it does not ask the media disk.
     */
    public static function of(Media $file): self
    {
        return new self(
            id: $file->id,
            name: $file->name,
            extension: strtolower(pathinfo($file->path, PATHINFO_EXTENSION)),
            size: $file->size,
            folder: $file->folder?->name,
        );
    }
}
