<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Data;

use Carbon\CarbonImmutable;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Enums\Theme;

/**
 * What the page Je account shows of an editor: who they are, how they log in and how the CMS looks for them.
 */
final readonly class AccountOverview
{
    /**
     * @param  list<Role>  $roles  in the order of the roles
     * @param  CarbonImmutable|null  $passwordChangedAt  null without a password, or for one set before this was noted
     * @param  CarbonImmutable|null  $twoFactorSince  null while two factor is off
     * @param  int  $recoveryCodesLeft  the unused recovery codes, 0 while two factor is off
     * @param  int  $recoveryCodes  how many recovery codes an editor gets to save
     * @param  CarbonImmutable|null  $emailLockedUntil  until when the address stays, while the old one can still undo the last change
     * @param  list<PasskeyOverview>  $passkeys  newest first
     * @param  bool  $passkeysSupported  whether the site can use passkeys at its address
     */
    public function __construct(
        public string $name,
        public string $email,
        public array $roles,
        public bool $hasPassword,
        public ?CarbonImmutable $passwordChangedAt,
        public ?CarbonImmutable $twoFactorSince,
        public int $recoveryCodesLeft,
        public int $recoveryCodes,
        public Theme $theme,
        public ?CarbonImmutable $emailLockedUntil,
        public array $passkeys,
        public bool $passkeysSupported,
    ) {}
}
