<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Actions\ConfirmWithPassword;
use Made\CmsPackage\Access\Data\PasswordConfirmation;
use Made\CmsPackage\Access\Enums\ConfirmationFailure;
use Made\CmsPackage\Access\Exceptions\ConfirmationRejected;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Database\Factories\Access\EditorFactory;
use PragmaRX\Google2FA\Google2FA;

function confirmationFailure(Closure $confirm): ?ConfirmationFailure
{
    try {
        $confirm();
    } catch (ConfirmationRejected $exception) {
        return $exception->failure;
    }

    return null;
}

it('confirms an editor with the right password', function (): void {
    $editor = Editor::factory()->create();

    ConfirmWithPassword::run(new PasswordConfirmation($editor, EditorFactory::PASSWORD));
})->throwsNoExceptions();

it('refuses a wrong password, and an editor without a password', function (Closure $editor, string $password): void {
    expect(confirmationFailure(fn () => ConfirmWithPassword::run(new PasswordConfirmation($editor(), $password))))
        ->toBe(ConfirmationFailure::Password);
})->with([
    'wrong password' => [fn (): Editor => Editor::factory()->create(), 'not-the-password'],
    'no password' => [fn (): Editor => Editor::factory()->withoutPassword()->create(), ''],
]);

it('asks the code from the app as well when two factor is on', function (): void {
    $editor = Editor::factory()->withTwoFactor()->create();
    $code = (new Google2FA)->getCurrentOtp(EditorFactory::TWO_FACTOR_SECRET);

    expect(confirmationFailure(fn () => ConfirmWithPassword::run(new PasswordConfirmation($editor, EditorFactory::PASSWORD))))
        ->toBe(ConfirmationFailure::TwoFactor)
        ->and(confirmationFailure(fn () => ConfirmWithPassword::run(new PasswordConfirmation($editor, EditorFactory::PASSWORD, twoFactorCode: '000000'))))
        ->toBe(ConfirmationFailure::TwoFactor)
        ->and(confirmationFailure(fn () => ConfirmWithPassword::run(new PasswordConfirmation($editor, EditorFactory::PASSWORD, twoFactorCode: $code))))
        ->toBeNull();
});

it('accepts a code from the app only once', function (): void {
    $editor = Editor::factory()->withTwoFactor()->create();
    $code = (new Google2FA)->getCurrentOtp(EditorFactory::TWO_FACTOR_SECRET);

    ConfirmWithPassword::run(new PasswordConfirmation($editor, EditorFactory::PASSWORD, twoFactorCode: $code));

    expect(confirmationFailure(fn () => ConfirmWithPassword::run(new PasswordConfirmation($editor->fresh() ?? $editor, EditorFactory::PASSWORD, twoFactorCode: $code))))
        ->toBe(ConfirmationFailure::TwoFactor);
});

it('accepts a recovery code instead, which then stops working', function (): void {
    $editor = Editor::factory()->withTwoFactor()->create();

    ConfirmWithPassword::run(new PasswordConfirmation($editor, EditorFactory::PASSWORD, recoveryCode: EditorFactory::RECOVERY_CODES[0]));

    expect($editor->fresh()?->two_factor_recovery_codes)->toBe([hash('sha256', EditorFactory::RECOVERY_CODES[1])]);
});

it('never uses up a recovery code with a wrong password', function (): void {
    $editor = Editor::factory()->withTwoFactor()->create();

    expect(confirmationFailure(fn () => ConfirmWithPassword::run(new PasswordConfirmation($editor, 'not-the-password', recoveryCode: EditorFactory::RECOVERY_CODES[0]))))
        ->toBe(ConfirmationFailure::Password)
        ->and($editor->fresh()?->two_factor_recovery_codes)->toHaveCount(2);
});
