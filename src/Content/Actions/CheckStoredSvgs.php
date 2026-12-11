<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Contracts\Filesystem\Cloud;
use League\Flysystem\UnableToReadFile;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\CheckedSvgs;
use Made\CmsPackage\Content\Exceptions\MediaDiskNotUsable;
use Made\CmsPackage\Content\Exceptions\SvgRefused;
use Made\CmsPackage\Content\Models\Media;

final class CheckStoredSvgs
{
    use AsAction;

    /**
     * Runs the check of an upload (CheckSvg) again on the svg every file of the library shows: once on a site that
     * had svgs before the check read them as UTF-8 only, since one of them could hide a script. It only names what
     * the check refuses now and changes nothing, so no page loses an image; an editor replaces or deletes the file in
     * Media. An svg that passes is safe as it is: the check and a browser read the same UTF-8. A version that waits
     * to be put back is private, so it is left alone.
     *
     * @throws MediaDiskNotUsable
     */
    public function handle(): CheckedSvgs
    {
        $disk = CheckMediaDisk::run();
        $checked = 0;
        $refused = [];

        foreach (Media::query()->drawings()->lazyById(100) as $media) {
            $checked++;
            $contents = $this->read($disk, $media->path);

            if ($contents === null) {
                $refused[] = ['id' => $media->id, 'name' => $media->name, 'reason' => 'missing'];

                continue;
            }

            try {
                CheckSvg::run($contents);
            } catch (SvgRefused $refusal) {
                $refused[] = ['id' => $media->id, 'name' => $media->name, 'reason' => $refusal->reason->value];
            }
        }

        return new CheckedSvgs($checked, $refused);
    }

    /**
     * The contents of the svg; null when it is not on the disk.
     */
    private function read(Cloud $disk, string $path): ?string
    {
        try {
            return $disk->get($path);
        } catch (UnableToReadFile) {
            return null;
        }
    }
}
