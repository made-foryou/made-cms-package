<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Event;
use Made\CmsPackage\Access\Actions\RemovePassword;
use Made\CmsPackage\Access\Data\PasswordRemoval;
use Made\CmsPackage\Access\Events\PasswordRemoved;
use Made\CmsPackage\Access\Exceptions\PasswordNotSet;
use Made\CmsPackage\Access\Models\Editor;

beforeEach(function (): void {
    Event::fake([PasswordRemoved::class]);
    $this->freezeTime();
});

it('removes the password and logs out every other device', function (): void {
    $editor = Editor::factory()->create(['password_changed_at' => now()->subYear(), 'remember_token' => 'remembered-elsewhere']);

    $twoFactorOff = RemovePassword::run(new PasswordRemoval($editor, keepRemembered: false, userAgent: 'Safari'));

    $fresh = $editor->fresh();

    expect($twoFactorOff)->toBeFalse()
        ->and($fresh?->password)->toBeNull()
        ->and($fresh?->password_changed_at)->toBeNull()
        ->and($fresh?->sessions_valid_from?->getTimestamp())->toBe(now()->getTimestamp())
        ->and($fresh?->remember_token)->toBeNull();

    Event::assertDispatched(PasswordRemoved::class, fn (PasswordRemoved $event): bool => $event->editor->is($editor)
        && ! $event->twoFactorOff
        && $event->userAgent === 'Safari');
});

it('turns two factor off with it, since that belongs to the password', function (): void {
    $editor = Editor::factory()->withTwoFactor()->create(['two_factor_last_used_timestep' => 123]);

    $twoFactorOff = RemovePassword::run(new PasswordRemoval($editor, keepRemembered: false, userAgent: null));

    $fresh = $editor->fresh();

    expect($twoFactorOff)->toBeTrue()
        ->and($fresh?->password)->toBeNull()
        ->and($fresh?->two_factor_secret)->toBeNull()
        ->and($fresh?->two_factor_recovery_codes)->toBeNull()
        ->and($fresh?->two_factor_confirmed_at)->toBeNull()
        ->and($fresh?->two_factor_last_used_timestep)->toBeNull();

    Event::assertDispatched(PasswordRemoved::class, fn (PasswordRemoved $event): bool => $event->twoFactorOff);
});

it('clears a two factor setup that was never confirmed without calling it on', function (): void {
    $editor = Editor::factory()->create(['two_factor_secret' => 'JBSWY3DPEHPK3PXP']);

    $twoFactorOff = RemovePassword::run(new PasswordRemoval($editor, keepRemembered: false, userAgent: null));

    expect($twoFactorOff)->toBeFalse()
        ->and($editor->fresh()?->two_factor_secret)->toBeNull();
});

it('keeps this device remembered with a new token when it was', function (): void {
    $editor = Editor::factory()->create(['remember_token' => 'remembered-elsewhere']);
    auth('made-cms')->login($editor, true);
    Cookie::flushQueuedCookies();

    RemovePassword::run(new PasswordRemoval($editor, keepRemembered: true, userAgent: null));

    $token = $editor->fresh()?->remember_token;

    expect($token)->not->toBeNull()->not->toBe('remembered-elsewhere')
        ->and(Cookie::hasQueued(auth('made-cms')->getRecallerName()))->toBeTrue()
        ->and(auth('made-cms')->user()?->is($editor))->toBeTrue();
});

it('refuses an editor without a password and changes nothing', function (): void {
    $editor = Editor::factory()->withoutPassword()->create(['remember_token' => 'remembered-elsewhere']);

    expect(fn () => RemovePassword::run(new PasswordRemoval($editor, keepRemembered: false, userAgent: null)))
        ->toThrow(PasswordNotSet::class);

    expect($editor->fresh()?->remember_token)->toBe('remembered-elsewhere')
        ->and($editor->fresh()?->sessions_valid_from)->toBeNull();

    Event::assertNotDispatched(PasswordRemoved::class);
});

it('decides from the row as it is now, not from the model it is handed', function (): void {
    $editor = Editor::factory()->create();
    $stale = Editor::query()->findOrFail($editor->id);
    $editor->forceFill(['password' => null])->save();

    expect(fn () => RemovePassword::run(new PasswordRemoval($stale, keepRemembered: false, userAgent: null)))
        ->toThrow(PasswordNotSet::class);
});
