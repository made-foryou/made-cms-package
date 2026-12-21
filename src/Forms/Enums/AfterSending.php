<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Enums;

/**
 * What a visitor sees after sending a form.
 */
enum AfterSending: string
{
    /** A thank-you text on the same page. */
    case Message = 'message';

    /** Another page of the site, a destination of cms_links. */
    case Page = 'page';
}
