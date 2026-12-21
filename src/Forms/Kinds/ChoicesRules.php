<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Kinds;

use Made\CmsPackage\Forms\Enums\FormDefinitionError;

/**
 * Any number of the options, at least and at most as many as the editor sets.
 */
final class ChoicesRules extends KindRules
{
    public function tidy(array $settings, string $path): array
    {
        $this->refuseUnknown($settings, ['options', 'min_choices', 'max_choices'], $path);

        $options = $this->tidyOptions($settings, $path);
        $min = $this->tidyLimit($settings, 'min_choices', count($options), $path);
        $max = $this->tidyLimit($settings, 'max_choices', count($options), $path);

        $this->refuseWhen($min !== null && $max !== null && $max < $min, "{$path}.max_choices", FormDefinitionError::RangeReversed);

        return ['options' => $options, 'min_choices' => $min, 'max_choices' => $max];
    }
}
