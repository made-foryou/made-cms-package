<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Enums;

/**
 * What became of what a visitor sent, as the counts of a form keep it.
 */
enum SubmissionOutcome: string
{
    /** The form took it. */
    case Received = 'received';
}
