<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Enums;

use Made\CmsPackage\Content\Data\AltRow;

/**
 * A filter of the screen Alt-teksten: the round the editor goes through. Missing and only the file name are work (an
 * image that is saved in order leaves the round); described, decorative and all are rounds to look over.
 */
enum AltFilter: string
{
    case Missing = 'missing';
    case FileName = 'file_name';
    case Described = 'described';
    case Decorative = 'decorative';
    case All = 'all';

    public function matches(AltRow $row): bool
    {
        return $this->includes($row->standing);
    }

    public function includes(AltStanding $standing): bool
    {
        return $this === self::All || $standing->value === $this->value;
    }

    public function isWork(): bool
    {
        return $this === self::Missing || $this === self::FileName;
    }

    /**
     * The filter whose round an image is in first: its own standing.
     */
    public static function of(AltStanding $standing): self
    {
        return self::from($standing->value);
    }
}
