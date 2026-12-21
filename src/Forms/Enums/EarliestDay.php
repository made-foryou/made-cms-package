<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Enums;

/**
 * The first day a visitor may choose in a date, counted from the day the visitor sends the form.
 */
enum EarliestDay: string
{
    case Today = 'today';
    case Tomorrow = 'tomorrow';
    /** A week after today. */
    case Week = 'week';
}
