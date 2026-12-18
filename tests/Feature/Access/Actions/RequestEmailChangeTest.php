<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Made\CmsPackage\Access\Actions\IssueLoginCode;
use Made\CmsPackage\Access\Actions\RequestEmailChange;
use Made\CmsPackage\Access\Data\EmailChangeRequest;
use Made\CmsPackage\Access\Enums\EmailChangeFailure;
use Made\CmsPackage\Access\Events\EmailChangeRequested;
use Made\CmsPackage\Access\Exceptions\EmailChangeRejected;
use Made\CmsPackage\Access\Models\ConfirmationCode;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\EmailChange;
use Made\CmsPackage\Access\Models\LoginCode;

beforeEach(function (): void {
    Event::fake([EmailChangeRequested::class]);
    $this->editor = Editor::factory()->create(['email' => 'current@example.org']);
});

function requestEmailChange(Editor $editor, string $email, string $binding = 'browser-binding'): EmailChange
{
    return RequestEmailChange::run(new EmailChangeRequest($editor, $email, $binding));
}

it('keeps a code of six digits for the new address for ten minutes, as a keyed hash, bound to the browser', function (): void {
    $this->freezeTime();

    $change = requestEmailChange($this->editor, '  New@Example.org ');

    expect($change->editor_id)->toBe($this->editor->id)
        ->and($change->email)->toBe('new@example.org')
        ->and($change->previous_email)->toBe('current@example.org')
        ->and($change->session_hash)->toBe(hash('sha256', 'browser-binding'))
        ->and($change->expires_at->getTimestamp())->toBe(now()->addMinutes(10)->getTimestamp())
        ->and($change->confirmed_at)->toBeNull()
        ->and(LoginCode::query()->count())->toBe(0)
        ->and(ConfirmationCode::query()->count())->toBe(0);

    Event::assertDispatched(EmailChangeRequested::class, function (EmailChangeRequested $event) use ($change): bool {
        return $event->issued->change->is($change)
            && preg_match('/^\d{6}$/', $event->issued->code) === 1
            && $change->code_hash === IssueLoginCode::make()->codeHash($event->issued->code);
    });
});

it('leaves the address of the editor as it is until the code is typed', function (): void {
    requestEmailChange($this->editor, 'new@example.org');

    expect($this->editor->fresh()?->email)->toBe('current@example.org');
});

it('answers the same for an address that has an account, but mails it nothing', function (): void {
    Editor::factory()->create(['email' => 'taken@example.org']);

    $change = requestEmailChange($this->editor, 'taken@example.org');

    expect($change->email)->toBe('taken@example.org')
        ->and(EmailChange::query()->pending()->count())->toBe(1);

    Event::assertNotDispatched(EmailChangeRequested::class);
});

it('mails nothing to the old address of another change that can still be undone', function (): void {
    EmailChange::factory()->confirmed()->create(['previous_email' => 'held@example.org']);

    requestEmailChange($this->editor, 'held@example.org');

    Event::assertNotDispatched(EmailChangeRequested::class);
});

it('refuses the address the editor has already', function (): void {
    expect(fn () => requestEmailChange($this->editor, ' Current@Example.org'))
        ->toThrow(fn (EmailChangeRejected $rejected) => expect($rejected->failure)->toBe(EmailChangeFailure::Same));

    expect(EmailChange::query()->count())->toBe(0);
    Event::assertNotDispatched(EmailChangeRequested::class);
});

it('refuses a new change while the last one can still be undone, and says until when', function (): void {
    $this->freezeTime();
    $last = EmailChange::factory()->for($this->editor)->confirmed()->create();

    expect(fn () => requestEmailChange($this->editor, 'new@example.org'))
        ->toThrow(function (EmailChangeRejected $rejected) use ($last): void {
            expect($rejected->failure)->toBe(EmailChangeFailure::TooSoon)
                ->and($rejected->until?->getTimestamp())->toBe($last->undo_expires_at?->getTimestamp());
        });

    $this->travel(24)->hours();

    requestEmailChange($this->editor, 'new@example.org');

    Event::assertDispatchedTimes(EmailChangeRequested::class, 1);
});

it('replaces the earlier request of the same browser only', function (): void {
    $here = requestEmailChange($this->editor, 'first@example.org');
    $elsewhere = requestEmailChange($this->editor, 'other@example.org', 'another-browser');

    $newer = requestEmailChange($this->editor, 'second@example.org');

    expect(EmailChange::query()->pending()->orderBy('id')->pluck('id')->all())->toBe([$elsewhere->id, $newer->id])
        ->and($here->fresh()?->consumed_at)->not->toBeNull();
});
