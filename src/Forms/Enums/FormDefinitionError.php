<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Enums;

/**
 * What is wrong with a definition of a form (CheckFormDefinition): a screen turns it into a message at its field.
 */
enum FormDefinitionError: string
{
    case NameMissing = 'name_missing';

    case NameTooLong = 'name_too_long';

    case PurposeTooLong = 'purpose_too_long';

    /** Not an address a mail can go to, or longer than an address may be. */
    case AddressInvalid = 'address_invalid';

    case ThanksTooLong = 'thanks_too_long';

    case LabelMissing = 'label_missing';

    case LabelTooLong = 'label_too_long';

    case HelpTooLong = 'help_too_long';

    /** Two fields of the definition name the same field. */
    case KeyRepeated = 'key_repeated';
}
