<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Made\CmsPackage\Access\Actions\UndoEmailChange;
use Made\CmsPackage\Access\Data\EmailChangeUndo;
use Made\CmsPackage\Access\Events\EditorEmailChangeUndone;
use Made\CmsPackage\Access\Exceptions\EmailUndoExpired;
use Made\CmsPackage\Access\Models\ConfirmationCode;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\EmailChange;
use Made\CmsPackage\Access\Models\LoginCode;
use Made\CmsPackage\Access\Models\Passkey;
use Made\CmsPackage\Database\Factories\Access\EmailChangeFactory;

beforeEach(function (): void {
    Event::fake([EditorEmailChangeUndone::class]);
    $this->freezeTime();
    $this->editor = Editor::factory()->withTwoFactor()->create([
        'email' => 'new@example.org',
        'password_changed_at' => now()->subMonth(),
        'remember_token' => 'remembered-elsewhere',
    ]);
    $this->change = EmailChange::factory()->for($this->editor)->confirmed()->create([
        'email' => 'new@example.org',
        'previous_email' => 'old@example.org',
    ]);
});

function undoEmailChange(string $token = EmailChangeFactory::UNDO_TOKEN): EmailChange
{
    return UndoEmailChange::run(new EmailChangeUndo($token, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/131.0'));
}

it('puts the old address back, takes the password and two factor away and logs out every device', function (): void {
    $undone = undoEmailChange();

    $fresh = $this->editor->fresh();

    expect($undone->is($this->change))->toBeTrue()
        ->and($undone->undone_at?->getTimestamp())->toBe(now()->getTimestamp())
        ->and($fresh?->email)->toBe('old@example.org')
        ->and($fresh?->password)->toBeNull()
        ->and($fresh?->password_changed_at)->toBeNull()
        ->and($fresh?->two_factor_secret)->toBeNull()
        ->and($fresh?->two_factor_recovery_codes)->toBeNull()
        ->and($fresh?->two_factor_confirmed_at)->toBeNull()
        ->and($fresh?->remember_token)->toBeNull()
        ->and($fresh?->sessions_valid_from?->getTimestamp())->toBe(now()->getTimestamp());

    Event::assertDispatched(EditorEmailChangeUndone::class, fn (EditorEmailChangeUndone $event): bool => $event->editor->id === $this->editor->id
        && $event->change->is($this->change)
        && $event->userAgent !== null);
});

it('takes every passkey of the editor away, and only theirs', function (): void {
    Passkey::factory()->for($this->editor)->count(2)->create();
    $other = Passkey::factory()->create();

    undoEmailChange();

    expect(Passkey::query()->orderBy('id')->pluck('id')->all())->toBe([$other->id]);
});

it('logs nobody in', function (): void {
    undoEmailChange();

    expect(Auth::guard('made-cms')->check())->toBeFalse();
});

it('works once', function (): void {
    undoEmailChange();

    expect(fn () => undoEmailChange())->toThrow(EmailUndoExpired::class);
    Event::assertDispatchedTimes(EditorEmailChangeUndone::class, 1);
});

it('no longer works after a day, nor with a token that is not a link', function (Closure $undo): void {
    expect($undo)->toThrow(EmailUndoExpired::class);

    expect($this->editor->fresh()?->email)->toBe('new@example.org')
        ->and($this->editor->fresh()?->password)->not->toBeNull();
    Event::assertNotDispatched(EditorEmailChangeUndone::class);
})->with([
    'after a day' => [function (): void {
        test()->travel(24)->hours();
        undoEmailChange();
    }],
    'another token' => [fn () => undoEmailChange(str_repeat('x', 64))],
    'the hash itself' => [fn () => undoEmailChange(hash('sha256', EmailChangeFactory::UNDO_TOKEN))],
]);

it('ends the codes that are still open: to confirm, to change the address, and to log in with the new address', function (): void {
    $confirmation = ConfirmationCode::factory()->for($this->editor)->create();
    $request = EmailChange::factory()->for($this->editor)->create(['previous_email' => 'new@example.org']);
    $newCode = LoginCode::factory()->create(['email' => 'new@example.org']);
    $otherCode = LoginCode::factory()->create(['email' => 'someone@example.org']);

    undoEmailChange();

    expect($confirmation->fresh()?->consumed_at)->not->toBeNull()
        ->and($request->fresh()?->consumed_at)->not->toBeNull()
        ->and($newCode->fresh()?->consumed_at)->not->toBeNull()
        ->and($otherCode->fresh()?->consumed_at)->toBeNull();
});

it('frees the address again, so it can change once more', function (): void {
    undoEmailChange();

    expect(EmailChange::query()->reserving('old@example.org')->exists())->toBeFalse()
        ->and(EmailChange::query()->ofEditor($this->editor->id)->undoable()->exists())->toBeFalse();
});
