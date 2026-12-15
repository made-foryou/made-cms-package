<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Enums;

/**
 * Where the text of a place of a link comes from: the text of a button, the words of a link in rich text, the summary
 * of the item or strip a link field is in, or the label of the field when there is no summary. Only the text of a
 * button and the words of a link are what a visitor reads.
 */
enum LinkTextSource: string
{
    case Button = 'button';
    case Text = 'text';
    case Summary = 'summary';
    case Label = 'label';
}
