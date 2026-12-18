<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Actions\StartTwoFactorSetup;
use Made\CmsPackage\Access\Data\TwoFactorSetupRequest;
use Made\CmsPackage\Access\Exceptions\TwoFactorSetupNotAllowed;
use Made\CmsPackage\Access\Models\Editor;

it('makes a secret to scan without storing it', function (): void {
    config(['app.name' => 'TTV Merwestad']);
    $editor = Editor::factory()->create(['email' => 'editor@example.org']);

    $setup = StartTwoFactorSetup::run(new TwoFactorSetupRequest($editor));

    expect($setup->secret)->toMatch('/^[A-Z2-7]{32}$/')
        ->and($setup->otpauthUrl)->toStartWith('otpauth://totp/TTV%20Merwestad:editor%40example.org?secret='.$setup->secret)
        ->and($setup->otpauthUrl)->toContain('issuer=TTV%20Merwestad')
        ->and($editor->fresh()?->two_factor_secret)->toBeNull();
});

it('makes a new secret every time', function (): void {
    $editor = Editor::factory()->create();

    $first = StartTwoFactorSetup::run(new TwoFactorSetupRequest($editor));
    $second = StartTwoFactorSetup::run(new TwoFactorSetupRequest($editor));

    expect($second->secret)->not->toBe($first->secret);
});

it('refuses an editor without a password, since two factor belongs to the password', function (): void {
    $editor = Editor::factory()->withoutPassword()->create();

    expect(fn () => StartTwoFactorSetup::run(new TwoFactorSetupRequest($editor)))
        ->toThrow(TwoFactorSetupNotAllowed::class);
});

it('never replaces a second factor that is already on', function (): void {
    $editor = Editor::factory()->withTwoFactor()->create();

    expect(fn () => StartTwoFactorSetup::run(new TwoFactorSetupRequest($editor)))
        ->toThrow(TwoFactorSetupNotAllowed::class);
});
