<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Kinds;

final class EmailRules extends KindRules
{
    public function tidy(array $settings, string $path): array
    {
        $this->refuseUnknown($settings, ['confirm'], $path);

        return [
            'confirm' => $this->tidyBool($settings, 'confirm', false, $path),
        ];
    }
}
