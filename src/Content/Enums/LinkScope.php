<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Enums;

use Made\CmsPackage\Content\Data\LinkTarget;

/**
 * Where a link takes a visitor: a page or an address of the site itself, another site, or an email or a phone number.
 * The one rule for "links naar andere pagina's van je site" and "links naar buiten" (the card of a page, #96; the
 * screen Links, #82).
 */
enum LinkScope: string
{
    /** A page of the site, a path or the address of the site itself, or an anchor on the page. */
    case Site = 'site';

    /** An address on another site. */
    case Elsewhere = 'elsewhere';

    /** An email or a phone number: neither a page of the site nor another site. */
    case Contact = 'contact';

    public static function of(LinkKind $kind, ?string $url): self
    {
        if ($kind !== LinkKind::Address) {
            return $kind === LinkKind::Page ? self::Site : self::Contact;
        }

        $url = (string) $url;

        return match (true) {
            str_starts_with($url, '#') => self::Site,
            preg_match('/^(mailto|tel):/i', $url) === 1 => self::Contact,
            LinkTarget::from(['url' => $url])?->onSite() !== null => self::Site,
            default => self::Elsewhere,
        };
    }
}
