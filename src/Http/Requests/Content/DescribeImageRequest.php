<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Made\CmsPackage\Content\Actions\UpdateAltText;
use Made\CmsPackage\Content\Data\AltSearch;
use Made\CmsPackage\Content\Data\ImageDescription;
use Made\CmsPackage\Content\Enums\AltFilter;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Http\Cms\AltTextLinks;
use Made\CmsPackage\Http\Requests\LauncherRequest;

/**
 * The alt text of an image from the screen Alt-teksten, or that it is decorative, with the round and the images this
 * round put in order, so the screen goes on where the editor was.
 */
final class DescribeImageRequest extends LauncherRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'alt' => ['nullable', 'string', 'max:'.UpdateAltText::MAX_LENGTH],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'alt.max' => (string) __('made-cms-package::media.errors.alt_long', ['max' => UpdateAltText::MAX_LENGTH]),
            'alt.*' => (string) __('made-cms-package::media.errors.alt_text'),
        ];
    }

    public function toData(): ImageDescription
    {
        $alt = $this->input('alt');

        return new ImageDescription(
            alt: is_string($alt) ? $alt : null,
            decorative: $this->boolean('decorative'),
        );
    }

    /**
     * The round, as the form holds it; one the screen does not know lets the round of the image decide.
     */
    public function filter(): ?AltFilter
    {
        $filter = $this->input('filter');

        return is_string($filter) ? AltFilter::tryFrom($filter) : null;
    }

    /**
     * The images this round put in order, as the form holds it; anything else starts at none.
     */
    public function done(): int
    {
        $done = $this->input('done');
        $done = is_string($done) ? filter_var($done, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => AltSearch::MAX_DONE]]) : false;

        return $done === false ? 0 : $done;
    }

    /**
     * A refusal goes back to the image in the panel, where the message stands under the field.
     */
    protected function getRedirectUrl(): string
    {
        $media = $this->route('media');

        return AltTextLinks::screen($this->filter(), $media instanceof Media ? $media->id : null, $this->done(), panel: true);
    }
}
