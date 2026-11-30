<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Enums;

/**
 * How long a redirect means to last: for good, so search engines move the old address over to the new one, or for a
 * while, so they keep the old one.
 */
enum RedirectType: string
{
    case Permanent = 'permanent';
    case Temporary = 'temporary';

    /**
     * The status the redirect answers with.
     */
    public function status(): int
    {
        return match ($this) {
            self::Permanent => 301,
            self::Temporary => 302,
        };
    }
}
