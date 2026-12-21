<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Enums;

/**
 * The kind of a field of a form: a fixed set of ten, not an extension point of the site.
 */
enum FieldKind: string
{
    /** One line of text, such as a name or a postcode. */
    case ShortText = 'short_text';

    /** A text of more lines, such as a message. */
    case LongText = 'long_text';

    case Email = 'email';

    case Phone = 'phone';

    case Number = 'number';

    case Date = 'date';

    /** One of a few options, all in view. */
    case Choice = 'choice';

    /** Any number of a few options, all in view. */
    case Choices = 'choices';

    /** One option from a list that opens. */
    case Select = 'select';

    /** One box to tick, such as agreeing with the privacy statement. */
    case Checkbox = 'checkbox';
}
