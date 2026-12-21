<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Enums;

/**
 * Why a form cannot open (ListFormOpenRefusals): an open form always takes a submission and knows where it goes.
 */
enum OpenFormRefusal: string
{
    /** Every field is removed, or it never had one. */
    case NoFields = 'no_fields';

    /** It has no address of its own and the site has no default address. */
    case NoAddress = 'no_address';

    /** It sends a visitor to a page after sending, but no page is chosen. */
    case NoThanksPage = 'no_thanks_page';
}
