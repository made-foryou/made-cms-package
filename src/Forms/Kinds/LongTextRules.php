<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Kinds;

use Made\CmsPackage\Forms\Enums\TextRows;

final class LongTextRules extends KindRules
{
    /**
     * The most characters a long text holds, also when the editor sets no limit: about two pages.
     */
    public const int MAX_LENGTH = 5000;

    public function tidy(array $settings, string $path): array
    {
        $this->refuseUnknown($settings, ['rows', 'max_length', 'counter'], $path);

        return [
            'rows' => $this->tidyCase($settings, 'rows', TextRows::class, TextRows::Normal, $path),
            'max_length' => $this->tidyLimit($settings, 'max_length', self::MAX_LENGTH, $path),
            'counter' => $this->tidyBool($settings, 'counter', false, $path),
        ];
    }
}
