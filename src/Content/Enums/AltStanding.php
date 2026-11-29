<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Enums;

/**
 * How the alt text of an image stands (MeasureAltText): missing and only the file name are work for the screen
 * Alt-teksten; described and decorative (left without one on purpose) are in order.
 */
enum AltStanding: string
{
    case Missing = 'missing';
    case FileName = 'file_name';
    case Described = 'described';
    case Decorative = 'decorative';

    public function needsWork(): bool
    {
        return $this === self::Missing || $this === self::FileName;
    }
}
