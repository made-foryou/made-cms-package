<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\AltRoundStep;
use Made\CmsPackage\Content\Data\ImageDescription;
use Made\CmsPackage\Content\Enums\AltFilter;
use Made\CmsPackage\Content\Enums\MediaKind;
use Made\CmsPackage\Content\Exceptions\AltTextRefused;
use Made\CmsPackage\Content\Models\Media;

final class DescribeImageInRound
{
    use AsAction;

    /**
     * Saves the alt text of an image from the screen Alt-teksten (UpdateAltText, or MarkImageDecorative, which wins;
     * live at once, wherever the image is) and says what that did to the round: how the image stands now, whether it
     * was in the round, whether saving put a work image in order, and which image comes next. A decorative image the
     * editor unticked without a text is one without an alt text again (UnmarkImageDecorative). An image that still
     * has only its file name stays work, so the round never counts it as done. Without a round, the round is that of
     * the image as it was.
     *
     * @throws AltTextRefused for a file that is no image, or a text longer than an alt text holds
     */
    public function handle(Media $media, ImageDescription $description, ?AltFilter $filter = null): AltRoundStep
    {
        if ($media->kind !== MediaKind::Image) {
            throw AltTextRefused::because((string) __('made-cms-package::media.errors.alt_image'));
        }

        $before = MeasureAltText::run($media);
        $filter ??= AltFilter::of($before);
        $inRound = $filter->includes($before);

        try {
            match (true) {
                $description->decorative => MarkImageDecorative::run($media),
                $media->decorative && trim((string) $description->alt) === '' => UnmarkImageDecorative::run($media),
                default => UpdateAltText::run($media, $description->alt),
            };
        } catch (ValidationException $refusal) {
            throw AltTextRefused::because((string) $refusal->validator->errors()->first());
        }

        $after = MeasureAltText::run($media);

        return new AltRoundStep(
            filter: $filter,
            standing: $after,
            inRound: $inRound,
            settled: $inRound && $filter->isWork() && ! $after->needsWork(),
            next: $inRound ? ListAltRows::run()->nextInRound($filter, $media->id) : null,
        );
    }
}
