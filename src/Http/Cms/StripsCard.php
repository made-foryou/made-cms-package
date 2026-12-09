<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Made\CmsPackage\Content\Data\EditableStrip;
use Made\CmsPackage\Content\Data\EditableStrips;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Support\Locale;

/**
 * The card "Wat erop staat" on the screen of a page or of an article: the strips of the working copy as the structure
 * of the edit shell sums them up, each with the way into the shell with it chosen; a strip whose type left the
 * catalogue has none, as the shell cannot open it.
 */
final class StripsCard
{
    /**
     * @return list<array{label: string, summary: string, fields: string|null, hidden: bool, editUrl: string|null}>
     */
    public static function make(Page $page, EditableStrips $strips): array
    {
        $locale = Locale::launcher();
        $text = static fn (string $key): string => (string) __('made-cms-package::cms.edit.structure_texts.'.$key, [], $locale);

        return array_map(static fn (EditableStrip $strip): array => [
            'label' => $strip->label,
            'summary' => $strip->known ? ($strip->summary ?? $text('empty_strip')) : $text('unknown_summary'),
            'fields' => $strip->known ? trans_choice('made-cms-package::cms.edit.fields', $strip->fields, [], $locale) : null,
            'hidden' => ! $strip->visible,
            'editUrl' => $strip->known ? PageLinks::edit($page, $strip->id) : null,
        ], $strips->strips);
    }
}
