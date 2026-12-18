<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Notification;
use Made\CmsPackage\Access\Enums\AccountChange;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Notifications\AccountChangedNotification;

beforeEach(function (): void {
    Notification::fake();
});

it('turns two factor off, back at the card Inloggen, which says it once', function (Role $role): void {
    $editor = Editor::factory()->withRoles($role)->withTwoFactor()->create();

    $this->actingAs($editor, 'made-cms')
        ->withSession(confirmedSession(minutesAgo: 5))
        ->delete('made-cms/account/two-factor')
        ->assertRedirect('/made-cms/account#made-cms-inloggen');

    expect($editor->fresh()?->two_factor_confirmed_at)->toBeNull()
        ->and($editor->fresh()?->two_factor_secret)->toBeNull();

    Notification::assertSentOnDemandTimes(AccountChangedNotification::class, 1);
    Notification::assertSentOnDemand(AccountChangedNotification::class, fn (AccountChangedNotification $notification): bool => $notification->change === AccountChange::TwoFactorDisabled);

    $this->actingAs($editor->fresh() ?? $editor, 'made-cms')
        ->get('made-cms/account')
        ->assertSee('Tweestapsverificatie staat uit. Je krijgt er een mail over.')
        ->assertSee('<span class="pil">Uit</span>', false);

    $this->get('made-cms/account')->assertDontSee('Tweestapsverificatie staat uit.');
})->with(Role::cases());

it('asks first to confirm when the login is older than 15 minutes, and turns nothing off', function (?int $minutesAgo): void {
    $editor = Editor::factory()->withTwoFactor()->create();

    $this->actingAs($editor, 'made-cms')
        ->withSession($minutesAgo === null ? [] : confirmedSession($minutesAgo))
        ->delete('made-cms/account/two-factor')
        ->assertRedirect('/made-cms/account?venster=bevestigen&voor=tweestaps#made-cms-inloggen');

    expect($editor->fresh()?->two_factor_confirmed_at)->not->toBeNull();

    Notification::assertNothingSent();
})->with(['never confirmed' => [null], 'sixteen minutes ago' => [16]]);

it('goes back to the card Inloggen without a notice or a mail when two factor is off', function (): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->withSession(confirmedSession())
        ->delete('made-cms/account/two-factor')
        ->assertRedirect('/made-cms/account#made-cms-inloggen')
        ->assertSessionMissing('made-cms-package.account.login_notice');

    Notification::assertNothingSent();
});

it('lets no guest turn two factor off', function (): void {
    $editor = Editor::factory()->withTwoFactor()->create();

    $this->delete('made-cms/account/two-factor')->assertRedirect();

    expect($editor->fresh()?->two_factor_confirmed_at)->not->toBeNull();
});
