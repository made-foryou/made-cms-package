<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Made\CmsPackage\Content\Data\AltSearch;
use Made\CmsPackage\Content\Enums\AltFilter;
use Made\CmsPackage\Http\Requests\LauncherRequest;

/**
 * The address of the screen Alt-teksten: the round (filter), the image open in it (file) and the images this round
 * put in order (done). A screen never refuses its address: what it does not know is left out.
 */
final class ShowAltTextsRequest extends LauncherRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [];
    }

    public function toData(): AltSearch
    {
        $file = filter_var($this->text('file'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $done = filter_var($this->text('done'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => AltSearch::MAX_DONE]]);

        return new AltSearch(
            filter: AltFilter::tryFrom($this->text('filter')),
            fileId: $file === false ? null : $file,
            done: $done === false ? 0 : $done,
        );
    }

    private function text(string $key): string
    {
        $value = $this->query($key);

        return is_string($value) ? $value : '';
    }
}
