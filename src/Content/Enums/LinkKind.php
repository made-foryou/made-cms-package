<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Enums;

/**
 * What a link goes to: a page of the site, an address (on the site or elsewhere), an email or a phone number. An
 * anchor in a strip (#78) and a file of the media library (#80) join later.
 */
enum LinkKind: string
{
    case Page = 'page';
    case Address = 'address';
    case Email = 'email';
    case Phone = 'phone';
}
