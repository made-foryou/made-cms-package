<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Support\Str;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\MediaFile;
use Made\CmsPackage\Content\Data\MediaFiles;
use Made\CmsPackage\Content\Data\ShareImage;
use Made\CmsPackage\Content\Data\ShareImageDescription;
use Made\CmsPackage\Content\Enums\ShareImageRefusal;
use Made\CmsPackage\Content\Exceptions\MediaDiskNotUsable;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Support\Site;

final class DescribeShareImage
{
    use AsAction;

    /**
     * The image a shared link to a page shows: its share image, as the photo the site shows (never the thumbnail or
     * the original) at an address absolute from the url of the site, with its size and alt text; else, for an article,
     * its photo in the same way; else the default of the site (config meta.share_image); else none. A share image that
     * is gone, no image or an svg falls back and says why, a photo like that is passed over, and so is a media disk a
     * visitor cannot open (reported): the head of a page never throws.
     */
    public function handle(Page $page): ShareImageDescription
    {
        $id = $page->share_image_id;
        $photoId = $page->collection === null ? null : $page->photo_id;
        $files = self::find(array_values(array_filter([$id, $photoId], is_int(...))));
        $file = $id === null ? null : $files->find($id);
        $refusal = $id === null ? null : ShareImageRefusal::of($file?->kind, $file?->mime);
        $photo = $photoId === null ? null : $files->find($photoId);

        return new ShareImageDescription(
            file: $file,
            refusal: $refusal,
            own: $refusal === null ? self::shared($file) : null,
            photoFile: $photo,
            photo: self::shared($photo),
            fallback: FindDefaultShareImage::run(),
        );
    }

    /**
     * @param  list<int>  $ids
     */
    private static function find(array $ids): MediaFiles
    {
        try {
            return FindMedia::run($ids);
        } catch (MediaDiskNotUsable $unusable) {
            report($unusable);

            return new MediaFiles;
        }
    }

    /**
     * A file as a shared link shows it; null for none, for one it cannot show and without an address.
     */
    private static function shared(?MediaFile $file): ?ShareImage
    {
        if ($file === null || ShareImageRefusal::of($file->kind, $file->mime) !== null) {
            return null;
        }

        $url = Site::absolute($file->url);

        return $url === null ? null : new ShareImage($url, $file->width, $file->height, self::oneLine($file->alt));
    }

    private static function oneLine(?string $text): ?string
    {
        $text = Str::squish((string) $text);

        return $text === '' ? null : $text;
    }
}
