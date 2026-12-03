<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Access;

use Illuminate\Validation\Rule;
use Made\CmsPackage\Access\Data\ThemeChoice;
use Made\CmsPackage\Access\Enums\Theme;
use Made\CmsPackage\Http\Launcher\Visitor;
use Made\CmsPackage\Http\Requests\LauncherRequest;

/**
 * An editor chooses the theme of the CMS in the account menu: Systeem, Licht or Donker.
 */
final class ChooseThemeRequest extends LauncherRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'theme' => ['required', 'string', Rule::enum(Theme::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'theme.*' => (string) __('made-cms-package::account.theme.invalid'),
        ];
    }

    public function toData(): ThemeChoice
    {
        return new ThemeChoice(
            editor: Visitor::requireEditor($this),
            theme: Theme::from($this->string('theme')->toString()),
        );
    }
}
