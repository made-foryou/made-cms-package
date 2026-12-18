<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Made\CmsPackage\Access\Actions\RegenerateRecoveryCodes;
use Made\CmsPackage\Access\Actions\UseRecoveryCode;
use Made\CmsPackage\Access\Data\RecoveryCodesRequest;
use Made\CmsPackage\Access\Data\RecoveryCodeUse;
use Made\CmsPackage\Access\Events\RecoveryCodesRegenerated;
use Made\CmsPackage\Access\Exceptions\TwoFactorNotEnabled;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Database\Factories\Access\EditorFactory;

beforeEach(function (): void {
    Event::fake([RecoveryCodesRegenerated::class]);
});

it('makes new recovery codes and the old ones stop working', function (): void {
    config(['made-cms-package.two_factor.recovery_codes' => 8]);
    $editor = Editor::factory()->withTwoFactor()->create();

    $codes = RegenerateRecoveryCodes::run(new RecoveryCodesRequest($editor, userAgent: null));

    $stored = $editor->fresh() ?? $editor;

    expect($codes->codes)->toHaveCount(8)
        ->and($stored->two_factor_recovery_codes)->toBe(array_map(fn (string $code): string => hash('sha256', $code), $codes->codes))
        ->and(UseRecoveryCode::run(new RecoveryCodeUse($stored, EditorFactory::RECOVERY_CODES[0], userAgent: null)))->toBeFalse()
        ->and(UseRecoveryCode::run(new RecoveryCodeUse($stored, $codes->codes[0], userAgent: null)))->toBeTrue();
});

it('keeps the secret, so the app goes on working', function (): void {
    $editor = Editor::factory()->withTwoFactor()->create();

    RegenerateRecoveryCodes::run(new RecoveryCodesRequest($editor, userAgent: null));

    expect($editor->fresh()?->two_factor_secret)->toBe(EditorFactory::TWO_FACTOR_SECRET)
        ->and($editor->fresh()?->two_factor_confirmed_at)->not->toBeNull();
});

it('refuses while two factor is off', function (): void {
    $editor = Editor::factory()->create();

    expect(fn () => RegenerateRecoveryCodes::run(new RecoveryCodesRequest($editor, userAgent: null)))
        ->toThrow(TwoFactorNotEnabled::class);

    expect($editor->fresh()?->two_factor_recovery_codes)->toBeNull();
    Event::assertNotDispatched(RecoveryCodesRegenerated::class);
});

it('decides from the row as it is now, not from the model it is handed', function (): void {
    $editor = Editor::factory()->withTwoFactor()->create();
    Editor::query()->whereKey($editor->id)->update(['two_factor_confirmed_at' => null, 'two_factor_secret' => null]);

    expect(fn () => RegenerateRecoveryCodes::run(new RecoveryCodesRequest($editor, userAgent: null)))
        ->toThrow(TwoFactorNotEnabled::class);
});

it('dispatches an event with how many codes there are and the device', function (): void {
    config(['made-cms-package.two_factor.recovery_codes' => 8]);
    $editor = Editor::factory()->withTwoFactor()->create();

    RegenerateRecoveryCodes::run(new RecoveryCodesRequest($editor, userAgent: 'Firefox'));

    Event::assertDispatched(
        RecoveryCodesRegenerated::class,
        fn (RecoveryCodesRegenerated $event): bool => $event->editor->is($editor) && $event->count === 8 && $event->userAgent === 'Firefox',
    );
});
