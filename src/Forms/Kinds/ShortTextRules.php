<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Kinds;

use Made\CmsPackage\Forms\Enums\ShortTextContent;

final class ShortTextRules extends KindRules
{
    /**
     * The most characters a short text holds, also when the editor sets no limit.
     */
    public const int MAX_LENGTH = 255;

    public function tidy(array $settings, string $path): array
    {
        $this->refuseUnknown($settings, ['content', 'placeholder', 'max_length'], $path);

        return [
            'content' => $this->tidyCase($settings, 'content', ShortTextContent::class, ShortTextContent::Free, $path),
            'placeholder' => $this->tidyText($settings, 'placeholder', self::PLACEHOLDER_MAX_LENGTH, $path),
            'max_length' => $this->tidyLimit($settings, 'max_length', self::MAX_LENGTH, $path),
        ];
    }
}
