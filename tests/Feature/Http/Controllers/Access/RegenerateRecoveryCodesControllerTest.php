<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Notification;
use Made\CmsPackage\Access\Enums\AccountChange;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Notifications\AccountChangedNotification;
use Made\CmsPackage\Database\Factories\Access\EditorFactory;

beforeEach(function (): void {
    Notification::fake();
    config(['made-cms-package.two_factor.recovery_codes' => 8]);
});

it('makes new recovery codes and shows them once, after which the old ones no longer work', function (Role $role): void {
    $editor = Editor::factory()->withRoles($role)->withTwoFactor()->create();

    $this->actingAs($editor, 'made-cms')
        ->withSession(confirmedSession(minutesAgo: 5))
        ->post('made-cms/account/two-factor/recovery-codes')
        ->assertRedirect('/made-cms/account?venster=herstelcodes#made-cms-inloggen');

    $stored = $editor->fresh()?->two_factor_recovery_codes;

    expect($stored)->toHaveCount(8)
        ->not->toContain(hash('sha256', EditorFactory::RECOVERY_CODES[0]));

    Notification::assertSentOnDemand(AccountChangedNotification::class, fn (AccountChangedNotification $notification): bool => $notification->change === AccountChange::RecoveryCodesRegenerated);

    $response = $this->get('made-cms/account?venster=herstelcodes')
        ->assertSeeInOrder([
            'Bewaar je herstelcodes',
            'Je hebt nieuwe herstelcodes; de oude werken niet meer. Je krijgt er een mail over.',
            'Klaar',
        ])
        ->assertDontSee('stap 2 van 2')
        ->assertDontSee('Klaar, tweestaps staat aan');

    expect(array_map(fn (string $code): string => hash('sha256', $code), shownRecoveryCodes($response)))->toBe($stored);
})->with(Role::cases());

it('asks first to confirm when the login is older than 15 minutes, and makes no codes', function (): void {
    $editor = Editor::factory()->withTwoFactor()->create();

    $this->actingAs($editor, 'made-cms')
        ->withSession(confirmedSession(minutesAgo: 16))
        ->post('made-cms/account/two-factor/recovery-codes')
        ->assertRedirect('/made-cms/account?venster=bevestigen&voor=tweestaps#made-cms-inloggen');

    expect($editor->fresh()?->two_factor_recovery_codes)->toContain(hash('sha256', EditorFactory::RECOVERY_CODES[0]));

    Notification::assertNothingSent();
});

it('goes back to the card Inloggen without codes or a mail when two factor is off', function (): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->withSession(confirmedSession())
        ->post('made-cms/account/two-factor/recovery-codes')
        ->assertRedirect('/made-cms/account#made-cms-inloggen');

    Notification::assertNothingSent();
});

it('lets no guest make recovery codes', function (): void {
    $editor = Editor::factory()->withTwoFactor()->create();

    $this->post('made-cms/account/two-factor/recovery-codes')->assertRedirect();

    expect($editor->fresh()?->two_factor_recovery_codes)->toContain(hash('sha256', EditorFactory::RECOVERY_CODES[0]));
});
