<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Content\Collections\Collections;

/**
 * The name of a screen, wherever the CMS names it: the menu, its title, the trail, the edit bar and the sentences that
 * lead to it. Access knows nothing of the collection of the site, so the choice lives here.
 */
final class ScreenName
{
    /**
     * The news screen takes the label the site gives its collection ("Blog"); every other screen, and the news screen
     * of a site without a collection, its own name.
     */
    public static function of(Screen $screen): string
    {
        $collection = $screen === Screen::News ? app(Collections::class)->first() : null;

        return $collection === null ? $screen->label() : $collection->label();
    }
}
