<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Illuminate\Http\Response;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Data\PageTree;
use Made\CmsPackage\Forms\Actions\CheckFormDefinition;
use Made\CmsPackage\Http\Cms\FormLinks;
use Made\CmsPackage\Http\Cms\FormSettings;
use Made\CmsPackage\Http\Cms\FormStarts;
use Made\CmsPackage\Http\Cms\Shell;
use Made\CmsPackage\Support\Locale;

/**
 * The steps of a new form (design Formulieren 9.1, 9.2 and 9.4): its name, what it begins with and what for, then the
 * fields of that start, then what happens with a submission. One form, one step at a time by cms.js.
 */
final class NewFormResponse
{
    /** The steps before Klaar. */
    public const int STEPS = 3;

    /**
     * @param  list<Screen>  $screens  the screens of the editor, in menu order (ListScreens)
     * @param  PageTree  $pages  the pages of the site (ListPages)
     * @param  string|null  $defaultAddress  who gets the mail of a form without an address (FindDefaultRecipient)
     */
    public static function make(Editor $editor, array $screens, PageTree $pages, ?string $defaultAddress): Response
    {
        $locale = Locale::launcher();

        return Shell::respond('made-cms-package-launcher::cms.forms.create', $editor, $screens, Screen::Forms, [
            'storeUrl' => FormLinks::store(),
            'indexUrl' => FormLinks::index(),
            'steps' => self::STEPS,
            'nameLimit' => CheckFormDefinition::NAME_MAX_LENGTH,
            'purposeLimit' => CheckFormDefinition::PURPOSE_MAX_LENGTH,
            'startField' => FormStarts::FIELD,
            'starts' => array_map(static fn (array $start): array => [
                ...$start,
                'count' => trans_choice('made-cms-package::forms.screen.fields', count($start['fields']), [], $locale),
            ], FormStarts::options(old(FormStarts::FIELD), $locale)),
            'settings' => FormSettings::make($pages, $defaultAddress, $locale),
        ], pages: $pages);
    }
}
