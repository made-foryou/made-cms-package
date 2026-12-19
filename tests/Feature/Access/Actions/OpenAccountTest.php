<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Access\Actions\OpenAccount;
use Made\CmsPackage\Access\Data\PasskeyOverview;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Enums\Theme;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\EmailChange;
use Made\CmsPackage\Access\Models\Passkey;

it('tells the name, the address and the theme of the account', function (): void {
    $editor = Editor::factory()->withTheme(Theme::Dark)->create(['name' => 'Sam de Vries', 'email' => 'sam@example.org']);

    $account = OpenAccount::run($editor);

    expect($account->name)->toBe('Sam de Vries')
        ->and($account->email)->toBe('sam@example.org')
        ->and($account->theme)->toBe(Theme::Dark);
});

it('lists the roles of the account in the order of the roles', function (): void {
    $editor = Editor::factory()->withRoles(Role::Webmaster, Role::Admin, Role::ContentManager)->create();

    expect(OpenAccount::run($editor)->roles)->toBe([Role::Admin, Role::Webmaster, Role::ContentManager]);
});

it('tells whether the account has a password', function (): void {
    expect(OpenAccount::run(Editor::factory()->create())->hasPassword)->toBeTrue()
        ->and(OpenAccount::run(Editor::factory()->withoutPassword()->create())->hasPassword)->toBeFalse();
});

it('tells since when the password is set, unknown for a password from before that was noted', function (): void {
    $editor = Editor::factory()->create(['password_changed_at' => '2026-03-12 10:00:00']);

    expect(OpenAccount::run($editor)->passwordChangedAt?->toDateString())->toBe('2026-03-12')
        ->and(OpenAccount::run(Editor::factory()->create())->passwordChangedAt)->toBeNull()
        ->and(OpenAccount::run(Editor::factory()->withoutPassword()->create(['password_changed_at' => '2026-03-12 10:00:00']))->passwordChangedAt)->toBeNull();
});

it('tells since when two factor is on and how many recovery codes are left', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-12 09:30:00'));
    $editor = Editor::factory()->withTwoFactor()->create([
        'two_factor_recovery_codes' => array_map(fn (int $code): string => hash('sha256', (string) $code), range(1, 6)),
    ]);
    $this->travelTo(CarbonImmutable::parse('2026-12-18 10:00:00'));

    $account = OpenAccount::run($editor->fresh() ?? $editor);

    expect($account->twoFactorSince?->toDateTimeString())->toBe('2026-03-12 09:30:00')
        ->and($account->recoveryCodesLeft)->toBe(6)
        ->and($account->recoveryCodes)->toBe(8);
});

it('tells that two factor is off while it is not confirmed', function (): void {
    $editor = Editor::factory()->create(['two_factor_secret' => 'JBSWY3DPEHPK3PXP', 'two_factor_confirmed_at' => null]);

    $account = OpenAccount::run($editor);

    expect($account->twoFactorSince)->toBeNull()
        ->and($account->recoveryCodesLeft)->toBe(0);
});

it('counts the recovery codes the site sets', function (): void {
    config()->set('made-cms-package.two_factor.recovery_codes', 10);

    expect(OpenAccount::run(Editor::factory()->create())->recoveryCodes)->toBe(10);
});

it('tells until when the address stays, while the old one can still undo the last change', function (): void {
    $this->freezeTime();
    $editor = Editor::factory()->create();

    expect(OpenAccount::run($editor)->emailLockedUntil)->toBeNull();

    EmailChange::factory()->confirmed()->create(['editor_id' => $editor->id, 'undo_expires_at' => now()->addHours(3)]);

    expect(OpenAccount::run($editor)->emailLockedUntil?->getTimestamp())->toBe(now()->addHours(3)->getTimestamp());
});

it('lists the passkeys of the account, newest first, without those of another editor', function (): void {
    $editor = Editor::factory()->create();
    $this->travelTo('2026-10-12 09:00:00');
    $older = Passkey::factory()->for($editor)->create(['name' => 'Safari op Mac', 'last_used_at' => '2026-12-18 08:00:00']);
    $this->travelTo('2026-12-01 09:00:00');
    $newer = Passkey::factory()->for($editor)->create(['name' => 'Telefoon']);
    Passkey::factory()->create(['name' => 'Van een ander']);

    $passkeys = OpenAccount::run($editor)->passkeys;

    expect(array_map(fn (PasskeyOverview $passkey): array => [$passkey->id, $passkey->name], $passkeys))->toBe([[$newer->id, 'Telefoon'], [$older->id, 'Safari op Mac']])
        ->and($passkeys[1]->createdAt?->toDateString())->toBe('2026-10-12')
        ->and($passkeys[1]->lastUsedAt?->toDateString())->toBe('2026-12-18')
        ->and($passkeys[0]->lastUsedAt)->toBeNull();
});

it('tells whether the site can use passkeys, never on an ip address', function (): void {
    config(['app.url' => 'https://example.org']);
    expect(OpenAccount::run(Editor::factory()->create())->passkeysSupported)->toBeTrue();

    config(['app.url' => 'http://192.0.2.10']);
    expect(OpenAccount::run(Editor::factory()->create())->passkeysSupported)->toBeFalse();
});
