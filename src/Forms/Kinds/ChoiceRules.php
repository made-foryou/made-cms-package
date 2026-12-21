<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Kinds;

use Made\CmsPackage\Forms\Enums\FormDefinitionError;

/**
 * One of the options, and when the editor allows it, something else the visitor writes down.
 */
final class ChoiceRules extends KindRules
{
    /**
     * The option a visitor sends for something else; no option of the editor may be named so.
     */
    public const string OTHER = '_other';

    public function tidy(array $settings, string $path): array
    {
        $this->refuseUnknown($settings, ['options', 'other'], $path);

        $options = $this->tidyOptions($settings, $path);
        $index = array_search(self::OTHER, $options, true);

        $this->refuseWhen($index !== false, "{$path}.options.{$index}", FormDefinitionError::SettingInvalid);

        return [
            'options' => $options,
            'other' => $this->tidyBool($settings, 'other', false, $path),
        ];
    }
}
