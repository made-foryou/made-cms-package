<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

/**
 * The picture of a strip type in the catalogue of the edit shell: the file in the public folder of the site that
 * StripType::preview() names, with its size, so the catalogue keeps its place while the picture loads.
 */
final class StripPreview
{
    /**
     * The address carries the moment of the file, so a new screenshot shows at once. A file that is missing or whose
     * size cannot be read gives no picture: the type shows as a card without one and the shell never breaks on it.
     *
     * @return array{url: string, width: int, height: int}|null
     */
    public static function of(?string $path): ?array
    {
        if ($path === null) {
            return null;
        }

        $file = public_path($path);

        if (! is_file($file)) {
            return null;
        }

        // getimagesize() raises a notice for a file it cannot read, which the error handler of Laravel would throw.
        $size = @getimagesize($file);

        if ($size === false || $size[0] < 1 || $size[1] < 1) {
            return null;
        }

        return ['url' => asset($path).'?v='.filemtime($file), 'width' => $size[0], 'height' => $size[1]];
    }
}
