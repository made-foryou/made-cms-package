<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Enums;

/**
 * Where the text of a place of a link comes from: the text of a button, the summary of the item or strip a link field
 * is in, or the label of the field when there is no summary. Only the text of a button is what a visitor reads.
 */
enum LinkTextSource: string
{
    case Button = 'button';
    case Summary = 'summary';
    case Label = 'label';
}
