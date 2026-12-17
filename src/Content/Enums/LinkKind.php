<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Enums;

/**
 * What a link goes to: a page of the site, a strip on a page of the site, an address (on the site or elsewhere), an
 * email, a phone number or a document of the media library.
 */
enum LinkKind: string
{
    case Page = 'page';
    case Address = 'address';
    case Email = 'email';
    case Phone = 'phone';
    case File = 'file';
    case Strip = 'strip';

    /**
     * Whether a link of this kind can open in a new tab: an email and a phone number open a program.
     */
    public function opensInTab(): bool
    {
        return ! in_array($this, [self::Email, self::Phone], true);
    }

    /**
     * Whether a link of this kind can tell a search engine something (LinkRel): only an address.
     */
    public function hasRel(): bool
    {
        return $this === self::Address;
    }
}
