<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Enums;

/**
 * What a link goes to: a page of the site, an address (on the site or elsewhere), an email, a phone number or a document
 * of the media library. An anchor in a strip (#78) joins later.
 */
enum LinkKind: string
{
    case Page = 'page';
    case Address = 'address';
    case Email = 'email';
    case Phone = 'phone';
    case File = 'file';
}
