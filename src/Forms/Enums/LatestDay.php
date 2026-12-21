<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Enums;

/**
 * The last day a visitor may choose in a date, counted from the day the visitor sends the form.
 */
enum LatestDay: string
{
    case Today = 'today';
    /** A month after today. */
    case Month = 'month';
    /** A year after today. */
    case Year = 'year';
}
