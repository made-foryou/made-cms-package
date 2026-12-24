<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Illuminate\Http\Response;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Forms\Data\ListedForm;
use Made\CmsPackage\Http\Cms\FormLinks;
use Made\CmsPackage\Http\Cms\Shell;
use Made\CmsPackage\Support\Locale;

/**
 * Klaar (design Formulieren 9.5): once, right after the steps made the form. It is a draft; how much it asks, who gets
 * what comes in, and back to its row on Formulieren.
 */
final class FormCreatedResponse
{
    /**
     * @param  list<Screen>  $screens  the screens of the editor, in menu order (ListScreens)
     */
    public static function make(Editor $editor, array $screens, ListedForm $form): Response
    {
        $locale = Locale::launcher();
        $t = static fn (string $key, array $replace = []): string => (string) __('made-cms-package::forms.created.'.$key, $replace, $locale);

        return Shell::respond('made-cms-package-launcher::cms.forms.created', $editor, $screens, Screen::Forms, [
            'heading' => $t('heading', ['form' => $form->name]),
            'text' => implode(' ', array_filter([
                trans_choice('made-cms-package::forms.screen.fields', $form->fieldCount, [], $locale).'.',
                $form->recipient === null ? null : $t('recipient', ['address' => $form->recipient]),
                $t('hidden'),
            ])),
            'indexUrl' => FormLinks::index(),
            'rowUrl' => FormLinks::row($form->id),
        ]);
    }
}
