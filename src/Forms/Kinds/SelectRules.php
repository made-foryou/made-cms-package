<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Kinds;

final class SelectRules extends KindRules
{
    public function tidy(array $settings, string $path): array
    {
        $this->refuseUnknown($settings, ['options', 'placeholder'], $path);

        return [
            'options' => $this->tidyOptions($settings, $path),
            'placeholder' => $this->tidyText($settings, 'placeholder', self::PLACEHOLDER_MAX_LENGTH, $path),
        ];
    }
}
