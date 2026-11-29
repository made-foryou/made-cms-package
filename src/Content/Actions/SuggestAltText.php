<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Support\Str;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\AltTextSources;
use Made\CmsPackage\Content\Data\AltTextSuggestion;
use Made\CmsPackage\Content\Models\Media;

final class SuggestAltText
{
    use AsAction;

    public function __construct(
        private readonly AltTextSources $sources,
    ) {}

    /**
     * An alt text for the image, from the first source (AltTextSources) that proposes one that fits on one line in
     * what an alt text holds; a proposal that is empty or longer is passed by, whatever source gives it. Null when no
     * source has anything sensible: the screen then asks the editor to look.
     */
    public function handle(Media $media): ?AltTextSuggestion
    {
        foreach ($this->sources->sources as $source) {
            $suggestion = $source->suggest($media);
            $text = $suggestion === null ? '' : Str::squish($suggestion->text);

            if ($suggestion !== null && $text !== '' && mb_strlen($text) <= UpdateAltText::MAX_LENGTH) {
                return new AltTextSuggestion($text, $suggestion->origin);
            }
        }

        return null;
    }
}
