<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Kinds;

use Made\CmsPackage\Forms\Enums\FormDefinitionError;

final class NumberRules extends KindRules
{
    /**
     * The longest word after the number, such as "personen".
     */
    public const int UNIT_MAX_LENGTH = 30;

    public function tidy(array $settings, string $path): array
    {
        $this->refuseUnknown($settings, ['min', 'max', 'unit', 'whole'], $path);

        $min = $this->tidyNumber($settings, 'min', $path);
        $max = $this->tidyNumber($settings, 'max', $path);
        $unit = $this->tidyText($settings, 'unit', self::UNIT_MAX_LENGTH, $path);
        $whole = $this->tidyBool($settings, 'whole', true, $path);

        $this->refuseWhen($whole && is_float($min), "{$path}.min", FormDefinitionError::SettingInvalid);
        $this->refuseWhen($whole && is_float($max), "{$path}.max", FormDefinitionError::SettingInvalid);
        $this->refuseWhen($min !== null && $max !== null && $max < $min, "{$path}.max", FormDefinitionError::RangeReversed);

        return ['min' => $min, 'max' => $max, 'unit' => $unit, 'whole' => $whole];
    }
}
