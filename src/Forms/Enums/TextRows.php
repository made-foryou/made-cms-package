<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Enums;

/**
 * How high a long text is.
 */
enum TextRows: string
{
    case Small = 'small';
    case Normal = 'normal';
    case Large = 'large';

    /**
     * The lines it shows.
     */
    public function lines(): int
    {
        return match ($this) {
            self::Small => 3,
            self::Normal => 5,
            self::Large => 10,
        };
    }
}
