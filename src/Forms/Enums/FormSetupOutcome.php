<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Enums;

/**
 * What setting up a form from the code of a site did (SetUpForm).
 */
enum FormSetupOutcome: string
{
    /** The form was made, as a draft or open as the code asked. */
    case Created = 'created';

    /** A form with the key was there already, and stays as it is. */
    case Existing = 'existing';

    /** The code set the form up before and an editor removed it: it does not come back. */
    case Removed = 'removed';
}
