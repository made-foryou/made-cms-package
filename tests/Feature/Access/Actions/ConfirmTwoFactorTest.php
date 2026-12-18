<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Made\CmsPackage\Access\Actions\ConfirmTwoFactor;
use Made\CmsPackage\Access\Actions\VerifyTwoFactorCode;
use Made\CmsPackage\Access\Data\TwoFactorConfirmation;
use Made\CmsPackage\Access\Events\TwoFactorEnabled;
use Made\CmsPackage\Access\Exceptions\TwoFactorCodeRejected;
use Made\CmsPackage\Access\Exceptions\TwoFactorSetupNotAllowed;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Database\Factories\Access\EditorFactory;
use PragmaRX\Google2FA\Google2FA;

const NEW_TWO_FACTOR_SECRET = 'KRUGS4ZANFZSAYJAONSWG4TFOQQGC3TE';

function confirmTwoFactor(Editor $editor, ?string $code = null, string $secret = NEW_TWO_FACTOR_SECRET): mixed
{
    return ConfirmTwoFactor::run(new TwoFactorConfirmation(
        editor: $editor,
        secret: $secret,
        code: $code ?? (new Google2FA)->getCurrentOtp($secret),
        userAgent: 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Safari/605.1.15',
    ));
}

beforeEach(function (): void {
    Event::fake([TwoFactorEnabled::class]);
});

it('turns two factor on with a code from the app and hands out recovery codes once', function (): void {
    config(['made-cms-package.two_factor.recovery_codes' => 8]);
    $editor = Editor::factory()->create();

    $codes = confirmTwoFactor($editor);

    $stored = $editor->fresh();

    expect($stored?->two_factor_secret)->toBe(NEW_TWO_FACTOR_SECRET)
        ->and($stored?->two_factor_confirmed_at)->not->toBeNull()
        ->and($codes->codes)->toHaveCount(8)
        ->each->toMatch('/^[a-z0-9]{10}-[a-z0-9]{10}$/')
        ->and($stored?->two_factor_recovery_codes)->toBe(array_map(fn (string $code): string => hash('sha256', $code), $codes->codes));
});

it('stores the secret encrypted', function (): void {
    $editor = Editor::factory()->create();

    confirmTwoFactor($editor);

    expect(DB::table('cms_editors')->where('id', $editor->id)->value('two_factor_secret'))->not->toContain(NEW_TWO_FACTOR_SECRET);
});

it('uses up the code, so the same code cannot log in afterwards', function (): void {
    $editor = Editor::factory()->create();
    $code = (new Google2FA)->getCurrentOtp(NEW_TWO_FACTOR_SECRET);

    confirmTwoFactor($editor, $code);

    expect(VerifyTwoFactorCode::run($editor->fresh() ?? $editor, $code))->toBeFalse();
});

it('keeps two factor off and stores nothing after a wrong code', function (string $code): void {
    $editor = Editor::factory()->create();

    expect(fn () => confirmTwoFactor($editor, $code))->toThrow(TwoFactorCodeRejected::class);

    $stored = $editor->fresh();

    expect($stored?->two_factor_secret)->toBeNull()
        ->and($stored?->two_factor_confirmed_at)->toBeNull()
        ->and($stored?->two_factor_recovery_codes)->toBeNull();
    Event::assertNotDispatched(TwoFactorEnabled::class);
})->with(['000000', '12 34', '']);

it('refuses an editor without a password', function (): void {
    $editor = Editor::factory()->withoutPassword()->create();

    expect(fn () => confirmTwoFactor($editor))->toThrow(TwoFactorSetupNotAllowed::class);

    expect($editor->fresh()?->two_factor_confirmed_at)->toBeNull();
});

it('never replaces a second factor that is already on', function (): void {
    $editor = Editor::factory()->withTwoFactor()->create();

    expect(fn () => confirmTwoFactor($editor))->toThrow(TwoFactorSetupNotAllowed::class);

    expect($editor->fresh()?->two_factor_secret)->toBe(EditorFactory::TWO_FACTOR_SECRET);
});

it('decides from the row as it is now, not from the model it is handed', function (): void {
    $editor = Editor::factory()->create();
    Editor::query()->whereKey($editor->id)->update(['password' => null]);

    expect(fn () => confirmTwoFactor($editor))->toThrow(TwoFactorSetupNotAllowed::class);
});

it('dispatches an event with the device it was done on', function (): void {
    $editor = Editor::factory()->create();

    confirmTwoFactor($editor);

    Event::assertDispatched(
        TwoFactorEnabled::class,
        fn (TwoFactorEnabled $event): bool => $event->editor->is($editor) && str_contains((string) $event->userAgent, 'Safari'),
    );
});
