<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Made\CmsPackage\Access\Actions\ConfirmEmailChange;
use Made\CmsPackage\Access\Data\EmailChangeConfirmation;
use Made\CmsPackage\Access\Enums\EmailChangeFailure;
use Made\CmsPackage\Access\Events\EditorEmailChanged;
use Made\CmsPackage\Access\Exceptions\EmailChangeRejected;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\EmailChange;
use Made\CmsPackage\Access\Models\LoginCode;
use Made\CmsPackage\Database\Factories\Access\EmailChangeFactory;

beforeEach(function (): void {
    Event::fake([EditorEmailChanged::class]);
    $this->editor = Editor::factory()->create(['email' => 'current@example.org']);
});

function emailChangeConfirmation(Editor $editor, string $code = EmailChangeFactory::CODE, string $binding = EmailChangeFactory::BINDING): EmailChangeConfirmation
{
    return new EmailChangeConfirmation($editor, $code, $binding, 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) Safari/605.1.15');
}

function pendingEmailChange(Editor $editor, string $email = 'new@example.org'): EmailChange
{
    return EmailChange::factory()->for($editor)->create(['email' => $email, 'previous_email' => $editor->email]);
}

it('changes the address with the code from the mail and gives the old address a link for a day', function (): void {
    $this->freezeTime();
    $change = pendingEmailChange($this->editor);

    ConfirmEmailChange::run(emailChangeConfirmation($this->editor));

    $change->refresh();

    expect($this->editor->fresh()?->email)->toBe('new@example.org')
        ->and($change->previous_email)->toBe('current@example.org')
        ->and($change->consumed_at)->not->toBeNull()
        ->and($change->confirmed_at?->getTimestamp())->toBe(now()->getTimestamp())
        ->and($change->undo_expires_at?->getTimestamp())->toBe(now()->addHours(24)->getTimestamp())
        ->and(Editor::query()->firstWithEmail('new@example.org')?->id)->toBe($this->editor->id)
        ->and(Editor::query()->firstWithEmail('current@example.org'))->toBeNull();

    Event::assertDispatched(EditorEmailChanged::class, function (EditorEmailChanged $event) use ($change): bool {
        return $event->editor->id === $this->editor->id
            && $event->change->is($change)
            && strlen($event->undoToken) === 64
            && $change->undo_hash === hash('sha256', $event->undoToken)
            && $event->userAgent !== null;
    });
});

it('keeps the link as long as the config says', function (): void {
    $this->freezeTime();
    config()->set('made-cms-package.auth.email_undo_hours', 48);
    $change = pendingEmailChange($this->editor);

    ConfirmEmailChange::run(emailChangeConfirmation($this->editor));

    expect($change->fresh()?->undo_expires_at?->getTimestamp())->toBe(now()->addHours(48)->getTimestamp());
});

it('changes the address once per code', function (): void {
    pendingEmailChange($this->editor);

    ConfirmEmailChange::run(emailChangeConfirmation($this->editor));

    expect(fn () => ConfirmEmailChange::run(emailChangeConfirmation($this->editor)))->toThrow(EmailChangeRejected::class);
    Event::assertDispatchedTimes(EditorEmailChanged::class, 1);
});

it('refuses a wrong code, an expired one, one of another browser and one of another editor', function (Closure $change, Closure $confirmation): void {
    $change($this->editor);

    try {
        ConfirmEmailChange::run($confirmation($this->editor));
        $this->fail('The code was accepted.');
    } catch (EmailChangeRejected $exception) {
        expect($exception->failure)->toBe(EmailChangeFailure::Code);
    }

    expect($this->editor->fresh()?->email)->toBe('current@example.org');
    Event::assertNotDispatched(EditorEmailChanged::class);
})->with([
    'wrong code' => [fn (Editor $editor) => pendingEmailChange($editor), fn (Editor $editor) => emailChangeConfirmation($editor, '000000')],
    'expired' => [fn (Editor $editor) => EmailChange::factory()->for($editor)->expired()->create(), fn (Editor $editor) => emailChangeConfirmation($editor)],
    'another browser' => [fn (Editor $editor) => pendingEmailChange($editor), fn (Editor $editor) => emailChangeConfirmation($editor, binding: 'another-browser')],
    'another editor' => [fn (Editor $editor) => EmailChange::factory()->create(), fn (Editor $editor) => emailChangeConfirmation($editor)],
]);

it('stops a code after five wrong tries, also for the right code', function (): void {
    $change = pendingEmailChange($this->editor);

    foreach (range(1, 5) as $try) {
        expect(fn () => ConfirmEmailChange::run(emailChangeConfirmation($this->editor, '000000')))->toThrow(EmailChangeRejected::class);
    }

    expect($change->fresh()?->attempts)->toBe(5)
        ->and(fn () => ConfirmEmailChange::run(emailChangeConfirmation($this->editor)))->toThrow(EmailChangeRejected::class)
        ->and($this->editor->fresh()?->email)->toBe('current@example.org');
});

it('counts every try, also of requests at the same time that read the code before', function (): void {
    EmailChange::factory()->for($this->editor)->create(['attempts' => 4]);

    expect(fn () => ConfirmEmailChange::run(emailChangeConfirmation($this->editor, '000000')))->toThrow(EmailChangeRejected::class)
        ->and(fn () => ConfirmEmailChange::run(emailChangeConfirmation($this->editor)))->toThrow(EmailChangeRejected::class);
});

it('takes the newest request of the browser', function (): void {
    pendingEmailChange($this->editor, 'older@example.org');
    pendingEmailChange($this->editor, 'newest@example.org');

    ConfirmEmailChange::run(emailChangeConfirmation($this->editor));

    expect($this->editor->fresh()?->email)->toBe('newest@example.org');
});

it('refuses an address somebody got while the code was on its way', function (Closure $takeIt): void {
    pendingEmailChange($this->editor);
    $takeIt();

    expect(fn () => ConfirmEmailChange::run(emailChangeConfirmation($this->editor)))
        ->toThrow(fn (EmailChangeRejected $rejected) => expect($rejected->failure)->toBe(EmailChangeFailure::Taken));

    expect($this->editor->fresh()?->email)->toBe('current@example.org');
    Event::assertNotDispatched(EditorEmailChanged::class);
})->with([
    'another editor' => [fn () => Editor::factory()->create(['email' => 'new@example.org'])],
    'the old address of another change' => [fn () => EmailChange::factory()->confirmed()->create(['previous_email' => 'new@example.org'])],
]);

it('ends the other requests of the editor and the login codes of the old address', function (): void {
    pendingEmailChange($this->editor);
    $elsewhere = EmailChange::factory()->for($this->editor)->create(['session_hash' => hash('sha256', 'another-browser')]);
    $oldCode = LoginCode::factory()->create(['email' => 'current@example.org']);
    $otherCode = LoginCode::factory()->create(['email' => 'someone@example.org']);

    ConfirmEmailChange::run(emailChangeConfirmation($this->editor));

    expect($elsewhere->fresh()?->consumed_at)->not->toBeNull()
        ->and(LoginCode::query()->active()->orderBy('id')->pluck('id')->all())->toBe([$otherCode->id])
        ->and($oldCode->fresh()?->consumed_at)->not->toBeNull();
});
