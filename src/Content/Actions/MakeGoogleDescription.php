<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Models\Page;

final class MakeGoogleDescription
{
    use AsAction;

    /**
     * The description Google gets for a page: its own description, else the one it gets without
     * (MakeFallbackDescription); null for none.
     */
    public function handle(Page $page): ?string
    {
        return $page->meta_description ?? MakeFallbackDescription::run($page);
    }
}
