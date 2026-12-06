<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Made\CmsPackage\Content\PageTypes\PageTypes;

/**
 * The name of the kind of a page, the same on every screen.
 */
final class PageTypeName
{
    /**
     * Its label, "Gewone pagina" for an ordinary page, and its key with "niet meer gedefinieerd" for a type the site no
     * longer has.
     */
    public static function of(PageTypes $types, ?string $type, string $locale): string
    {
        return match (true) {
            $type === null => (string) __('made-cms-package::pages.types.ordinary', [], $locale),
            $types->has($type) => $types->find($type)->label(),
            default => (string) __('made-cms-package::pages.show.type.unknown', ['key' => $type], $locale),
        };
    }
}
