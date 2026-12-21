<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Kinds;

final class PhoneRules extends KindRules
{
    public function tidy(array $settings, string $path): array
    {
        $this->refuseUnknown($settings, ['dutch_only'], $path);

        return [
            'dutch_only' => $this->tidyBool($settings, 'dutch_only', false, $path),
        ];
    }
}
