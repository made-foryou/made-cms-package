<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Content\Data\PageMeta;
use Made\CmsPackage\Content\Data\ShareImageDescription;
use Made\CmsPackage\Content\Models\MediaFolder;
use Made\CmsPackage\Content\Models\Page;

/**
 * The card "Hoe je link gedeeld wordt" on the screen of a page or of an article: the shared link as an app shows it
 * (the image that is shared, the domain, the title and the description from Google) and the share image of the page
 * in the photo field, which measures as a link shows it, says what a link shows without one (the photo of an article,
 * the default of the site) and follows the card of Google (made-cms:meta). Saving sends only a changed choice.
 */
final class ShareCard
{
    /**
     * @param  list<Screen>  $screens
     * @param  PageMeta  $meta  what the head of the page tells Google now (DescribePageMeta)
     * @param  ShareImageDescription  $share  the image a shared link to the page shows now (DescribeShareImage)
     * @param  MediaFolder|null  $folder  the folder the picker and the upload field start in (MediaFolderMemory)
     * @param  bool  $saved  the card was saved right before
     * @return array<string, mixed>
     */
    public static function make(Page $page, array $screens, PageMeta $meta, ShareImageDescription $share, ?MediaFolder $folder, bool $saved, CardWords $words): array
    {
        $photo = PhotoField::make(
            name: 'share_image',
            id: 'made-cms-share',
            texts: $words->groups('share'),
            place: $words->text('share.heading'),
            value: $page->share_image_id,
            file: $share->file,
            refusal: $share->refusal,
            folder: $folder,
            screens: $screens,
            measures: true,
            fallback: self::instead($share),
            fallbackNotice: match (true) {
                $share->photo !== null => 'photo',
                $share->fallback !== null => 'default',
                default => null,
            },
        );

        return [
            'url' => PageLinks::shareImage($page),
            'preview' => self::preview($share, $photo['file']),
            'domain' => GoogleResult::host($meta->canonical),
            'title' => $meta->title,
            'description' => $meta->description,
            'indexable' => $meta->indexable,
            'saved' => $saved,
            'photo' => $photo,
            'config' => [...$photo['config'], 'submit' => 'changed', 'follow' => null],
        ];
    }

    /**
     * The image the preview shows: what a shared link shows now, small (the thumbnail of the share image, else what a
     * link shows without one); null for none.
     *
     * @param  array<string, mixed>|null  $file
     */
    private static function preview(ShareImageDescription $share, ?array $file): ?string
    {
        if ($share->own !== null) {
            $thumb = $file['thumb'] ?? null;

            return is_string($thumb) ? $thumb : $share->own->url;
        }

        return self::instead($share);
    }

    /**
     * What a shared link shows without a share image, small: the thumbnail of the photo of an article, else the
     * default of the site; null for none.
     */
    private static function instead(ShareImageDescription $share): ?string
    {
        if ($share->photo !== null) {
            return $share->photoFile->thumb ?? $share->photo->url;
        }

        return $share->fallback?->url;
    }
}
