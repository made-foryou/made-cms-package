<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Enums;

/**
 * What a visitor fills in in a short text. The browser fills most in already; a postcode and a web address are
 * checked as well.
 */
enum ShortTextContent: string
{
    case Free = 'free';
    /** The name of the sender, which later names a submission in the list. */
    case Name = 'name';
    case GivenName = 'given_name';
    case FamilyName = 'family_name';
    case Organization = 'organization';
    case StreetAddress = 'street_address';
    /** A Dutch postcode, such as 1234 AB. */
    case PostalCode = 'postal_code';
    case City = 'city';
    case Url = 'url';

    /**
     * The token by which a browser fills it in; none for free text.
     */
    public function autocomplete(): ?string
    {
        return match ($this) {
            self::Free => null,
            self::Name => 'name',
            self::GivenName => 'given-name',
            self::FamilyName => 'family-name',
            self::Organization => 'organization',
            self::StreetAddress => 'street-address',
            self::PostalCode => 'postal-code',
            self::City => 'address-level2',
            self::Url => 'url',
        };
    }
}
