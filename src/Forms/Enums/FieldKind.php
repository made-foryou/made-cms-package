<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Enums;

use Made\CmsPackage\Forms\Kinds\CheckboxRules;
use Made\CmsPackage\Forms\Kinds\ChoiceRules;
use Made\CmsPackage\Forms\Kinds\ChoicesRules;
use Made\CmsPackage\Forms\Kinds\DateRules;
use Made\CmsPackage\Forms\Kinds\EmailRules;
use Made\CmsPackage\Forms\Kinds\KindRules;
use Made\CmsPackage\Forms\Kinds\LongTextRules;
use Made\CmsPackage\Forms\Kinds\NumberRules;
use Made\CmsPackage\Forms\Kinds\PhoneRules;
use Made\CmsPackage\Forms\Kinds\SelectRules;
use Made\CmsPackage\Forms\Kinds\ShortTextRules;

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

    /**
     * What this kind of field allows: the one place for its settings.
     */
    public function rules(): KindRules
    {
        return match ($this) {
            self::ShortText => new ShortTextRules,
            self::LongText => new LongTextRules,
            self::Email => new EmailRules,
            self::Phone => new PhoneRules,
            self::Number => new NumberRules,
            self::Date => new DateRules,
            self::Choice => new ChoiceRules,
            self::Choices => new ChoicesRules,
            self::Select => new SelectRules,
            self::Checkbox => new CheckboxRules,
        };
    }
}
