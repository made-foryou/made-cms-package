<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Enums;

/**
 * Where a form stands. Only an open form takes submissions; a change to it reaches visitors at once, as a form has no
 * draft next to what is open.
 */
enum FormState: string
{
    /** Made, but never open yet. */
    case Draft = 'draft';

    /** Takes submissions. */
    case Open = 'open';

    /** Took submissions; visitors read that it is closed. It can open again. */
    case Closed = 'closed';
}
