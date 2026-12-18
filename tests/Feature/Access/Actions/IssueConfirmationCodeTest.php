<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Made\CmsPackage\Access\Actions\IssueConfirmationCode;
use Made\CmsPackage\Access\Actions\IssueLoginCode;
use Made\CmsPackage\Access\Data\ConfirmationCodeRequest;
use Made\CmsPackage\Access\Events\ConfirmationCodeIssued;
use Made\CmsPackage\Access\Models\ConfirmationCode;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\LoginCode;

it('stores a code of six digits for ten minutes, as a keyed hash, bound to the browser', function (): void {
    Event::fake([ConfirmationCodeIssued::class]);
    $this->freezeTime();
    $editor = Editor::factory()->create();

    $issued = IssueConfirmationCode::run(new ConfirmationCodeRequest($editor, 'browser-binding', 'Safari'));

    expect($issued->code)->toMatch('/^\d{6}$/')
        ->and($issued->userAgent)->toBe('Safari')
        ->and($issued->confirmationCode->editor_id)->toBe($editor->id)
        ->and($issued->confirmationCode->code_hash)->toBe(IssueLoginCode::make()->codeHash($issued->code))
        ->and($issued->confirmationCode->session_hash)->toBe(hash('sha256', 'browser-binding'))
        ->and($issued->confirmationCode->expires_at->getTimestamp())->toBe(now()->addMinutes(10)->getTimestamp())
        ->and(LoginCode::query()->count())->toBe(0);

    Event::assertDispatched(ConfirmationCodeIssued::class, fn (ConfirmationCodeIssued $event): bool => $event->issued === $issued);
});

it('replaces the earlier code of the same browser only', function (): void {
    Event::fake([ConfirmationCodeIssued::class]);
    $editor = Editor::factory()->create();
    $here = IssueConfirmationCode::run(new ConfirmationCodeRequest($editor, 'browser-binding', null));
    $elsewhere = IssueConfirmationCode::run(new ConfirmationCodeRequest($editor, 'another-browser', null));

    $newer = IssueConfirmationCode::run(new ConfirmationCodeRequest($editor, 'browser-binding', null));

    expect(ConfirmationCode::query()->active()->orderBy('id')->pluck('id')->all())
        ->toBe([$elsewhere->confirmationCode->id, $newer->confirmationCode->id])
        ->and($here->confirmationCode->fresh()?->consumed_at)->not->toBeNull();
});
