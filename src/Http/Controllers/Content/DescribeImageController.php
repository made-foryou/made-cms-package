<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Content\Actions\DescribeImageInRound;
use Made\CmsPackage\Content\Exceptions\AltTextRefused;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Http\Requests\Content\DescribeImageRequest;
use Made\CmsPackage\Http\Responses\AltRedirect;

/**
 * Saves the alt text of an image from Alt-teksten, or makes it decorative, live at once, and goes on with the round. A
 * refusal goes back under the field.
 */
final class DescribeImageController
{
    public function __invoke(DescribeImageRequest $request, Media $media): RedirectResponse
    {
        try {
            $step = DescribeImageInRound::run($media, $request->toData(), $request->filter());
        } catch (AltTextRefused $refusal) {
            $request->rejectWith('alt', $refusal->reason());
        }

        return AltRedirect::saved($media, $step, $request->done());
    }
}
