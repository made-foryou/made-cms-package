<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Models\Media;

final class CountImagesWithoutAlt
{
    use AsAction;

    /**
     * How many images have no alt text and are not decorative, by the rule of the library (MediaBuilder::withoutAlt):
     * the number another screen names when it points at Alt-teksten.
     */
    public function handle(): int
    {
        return Media::query()->withoutAlt()->count();
    }
}
