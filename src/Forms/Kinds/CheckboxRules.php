<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Kinds;

use Made\CmsPackage\Forms\Enums\FormDefinitionError;

/**
 * One box to tick, such as agreeing to the privacy statement; its label is the text beside the box.
 */
final class CheckboxRules extends KindRules
{
    public function tidy(array $settings, string $path): array
    {
        $this->refuseUnknown($settings, ['link'], $path);

        return ['link' => $this->tidyLink($settings, $path)];
    }

    /**
     * The id of the link destination behind the text, which opens in a new tab; none for a text without a link.
     *
     * @param  array<string, mixed>  $settings
     */
    private function tidyLink(array $settings, string $path): ?int
    {
        $value = $settings['link'] ?? null;

        if ($value === null) {
            return null;
        }

        $link = $this->wholeNumber($value);

        $this->refuseWhen($link === null || $link < 1, "{$path}.link", FormDefinitionError::SettingInvalid);

        return $link;
    }
}
