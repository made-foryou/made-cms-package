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
    /** A key of other characters than the CMS makes keys of: lower-case letters, digits and single hyphens. */
    case KeyInvalid = 'key_invalid';
    /** The field had another kind, and the form has been open: a new field takes its place. */
    case KindFixed = 'kind_fixed';
    /** A setting its kind does not have. */
    case SettingUnknown = 'setting_unknown';
    /** A setting of a type or value its kind does not take. */
    case SettingInvalid = 'setting_invalid';
    case SettingTooLong = 'setting_too_long';
    /** A number of characters or choices below one or above what the field holds. */
    case SettingOutOfRange = 'setting_out_of_range';
    /** A highest below the lowest, or a last day before the first. */
    case RangeReversed = 'range_reversed';
    case OptionsMissing = 'options_missing';
    case OptionMissing = 'option_missing';
    case OptionRepeated = 'option_repeated';
    case TooManyOptions = 'too_many_options';
}
