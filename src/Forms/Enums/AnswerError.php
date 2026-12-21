<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Enums;

/**
 * Why a field refuses the answer of a visitor. Http turns it into a sentence under the field, with the parameters of
 * the refusal (AnswerRefusal); it never names the field, the visitor reads it right under it.
 */
enum AnswerError: string
{
    /** A required text, email, phone, number or date without an answer. */
    case Empty = 'empty';
    /** A required select without a choice, or a choice it does not have. */
    case NothingSelected = 'nothing_selected';
    /** A required choice or choices without a choice, or a choice they do not have. */
    case NothingChosen = 'nothing_chosen';
    /** A required checkbox that is not ticked. */
    case NotTicked = 'not_ticked';
    /** More characters than the field holds; parameter max. */
    case TooLong = 'too_long';
    case PostcodeInvalid = 'postcode_invalid';
    case UrlInvalid = 'url_invalid';
    case EmailInvalid = 'email_invalid';
    /** The address typed a second time is another one. */
    case EmailsDiffer = 'emails_differ';
    case PhoneInvalid = 'phone_invalid';
    case DutchPhoneInvalid = 'dutch_phone_invalid';
    case NotANumber = 'not_a_number';
    case NotWhole = 'not_whole';
    /** A point before three digits, as in 1.000: it may separate thousands as well as decimals. */
    case ThousandsSeparator = 'thousands_separator';
    /** A number below the lowest or above the highest; parameters min and max, each only when the field has it. */
    case OutOfRange = 'out_of_range';
    case DateInvalid = 'date_invalid';
    /** A day before the first the field allows; parameter earliest, an EarliestDay. */
    case TooEarly = 'too_early';
    /** A day after the last the field allows; parameter latest, a LatestDay. */
    case TooLate = 'too_late';
    /** Something else chosen, without writing down what. */
    case OtherMissing = 'other_missing';
    /** Fewer choices than the field asks; parameter min. */
    case TooFewChosen = 'too_few_chosen';
    /** More choices than the field allows; parameter max. */
    case TooManyChosen = 'too_many_chosen';
}
