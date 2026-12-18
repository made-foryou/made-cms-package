<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Made\CmsPackage\Access\Actions\UseRecoveryCode;
use Made\CmsPackage\Access\Data\RecoveryCodeUse;
use Made\CmsPackage\Access\Events\RecoveryCodeUsed;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Database\Factories\Access\EditorFactory;

beforeEach(function (): void {
    Event::fake([RecoveryCodeUsed::class]);
});

function useRecoveryCode(Editor $editor, string $typed, ?string $userAgent = null): bool
{
    return UseRecoveryCode::run(new RecoveryCodeUse($editor, $typed, $userAgent));
}

it('accepts a recovery code once, also with spaces and capitals', function (string $typed): void {
    $editor = Editor::factory()->withTwoFactor()->create();

    expect(useRecoveryCode($editor, $typed))->toBeTrue()
        ->and($editor->fresh()?->two_factor_recovery_codes)->toBe([hash('sha256', EditorFactory::RECOVERY_CODES[1])])
        ->and(useRecoveryCode($editor->fresh() ?? $editor, EditorFactory::RECOVERY_CODES[0]))->toBeFalse();
})->with([
    'as shown' => EditorFactory::RECOVERY_CODES[0],
    'with spaces and capitals' => '  '.strtoupper(EditorFactory::RECOVERY_CODES[0]).' ',
]);

it('refuses a code that is not one of the recovery codes', function (): void {
    $editor = Editor::factory()->withTwoFactor()->create();

    expect(useRecoveryCode($editor, 'herstel-code-drie'))->toBeFalse()
        ->and($editor->fresh()?->two_factor_recovery_codes)->toHaveCount(2);
    Event::assertNotDispatched(RecoveryCodeUsed::class);
});

it('lets only one of two requests with the same codes use one', function (): void {
    $editor = Editor::factory()->withTwoFactor()->create();
    $stale = Editor::query()->findOrFail($editor->id);

    expect(useRecoveryCode($editor, EditorFactory::RECOVERY_CODES[0]))->toBeTrue()
        ->and(useRecoveryCode($stale, EditorFactory::RECOVERY_CODES[1]))->toBeFalse();
    Event::assertDispatchedTimes(RecoveryCodeUsed::class, 1);
});

it('dispatches an event with how many codes are left and the device', function (): void {
    $editor = Editor::factory()->withTwoFactor()->create();

    useRecoveryCode($editor, EditorFactory::RECOVERY_CODES[0], 'Firefox');

    Event::assertDispatched(
        RecoveryCodeUsed::class,
        fn (RecoveryCodeUsed $event): bool => $event->editor->is($editor) && $event->left === 1 && $event->userAgent === 'Firefox',
    );
});
