<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Made\CmsPackage\Access\Actions\TurnOffTwoFactor;
use Made\CmsPackage\Access\Data\TwoFactorShutdown;
use Made\CmsPackage\Access\Events\TwoFactorDisabled;
use Made\CmsPackage\Access\Exceptions\TwoFactorNotEnabled;
use Made\CmsPackage\Access\Models\Editor;

beforeEach(function (): void {
    Event::fake([TwoFactorDisabled::class]);
});

it('turns two factor off and the recovery codes stop working', function (): void {
    $editor = Editor::factory()->withTwoFactor()->create(['two_factor_last_used_timestep' => 123]);

    TurnOffTwoFactor::run(new TwoFactorShutdown($editor, userAgent: null));

    $stored = $editor->fresh();

    expect($stored?->two_factor_secret)->toBeNull()
        ->and($stored?->two_factor_recovery_codes)->toBeNull()
        ->and($stored?->two_factor_confirmed_at)->toBeNull()
        ->and($stored?->two_factor_last_used_timestep)->toBeNull();
});

it('keeps the password and the other devices logged in', function (): void {
    $editor = Editor::factory()->withTwoFactor()->create(['remember_token' => 'remembered-elsewhere', 'sessions_valid_from' => null]);
    $password = $editor->password;

    TurnOffTwoFactor::run(new TwoFactorShutdown($editor, userAgent: null));

    $stored = $editor->fresh();

    expect($stored?->password)->toBe($password)
        ->and($stored?->remember_token)->toBe('remembered-elsewhere')
        ->and($stored?->sessions_valid_from)->toBeNull();
});

it('refuses while two factor is off', function (): void {
    $editor = Editor::factory()->create();

    expect(fn () => TurnOffTwoFactor::run(new TwoFactorShutdown($editor, userAgent: null)))->toThrow(TwoFactorNotEnabled::class);

    Event::assertNotDispatched(TwoFactorDisabled::class);
});

it('decides from the row as it is now, not from the model it is handed', function (): void {
    $editor = Editor::factory()->withTwoFactor()->create();
    Editor::query()->whereKey($editor->id)->update(['two_factor_confirmed_at' => null, 'two_factor_secret' => null]);

    expect(fn () => TurnOffTwoFactor::run(new TwoFactorShutdown($editor, userAgent: null)))->toThrow(TwoFactorNotEnabled::class);
});

it('dispatches an event with the device it was done on', function (): void {
    $editor = Editor::factory()->withTwoFactor()->create();

    TurnOffTwoFactor::run(new TwoFactorShutdown($editor, userAgent: 'Firefox'));

    Event::assertDispatched(
        TwoFactorDisabled::class,
        fn (TwoFactorDisabled $event): bool => $event->editor->is($editor) && $event->userAgent === 'Firefox',
    );
});
