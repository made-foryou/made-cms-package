<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Actions\CheckEmailTaken;
use Made\CmsPackage\Access\Data\EmailCandidate;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\EmailChange;

function emailTaken(string $email): bool
{
    return CheckEmailTaken::run(new EmailCandidate($email));
}

it('leaves an address free that nobody has', function (): void {
    Editor::factory()->create(['email' => 'someone@example.org']);

    expect(emailTaken('nobody@example.org'))->toBeFalse();
});

it('takes the address of an editor, typed in any case and with spaces', function (): void {
    Editor::factory()->create(['email' => 'someone@example.org']);

    expect(emailTaken('  Someone@Example.ORG '))->toBeTrue();
});

it('holds the old address of a change while its link can still undo it', function (): void {
    $this->freezeTime();

    EmailChange::factory()->confirmed()->create(['previous_email' => 'old@example.org']);

    expect(emailTaken('old@example.org'))->toBeTrue();

    $this->travel(24)->hours();

    expect(emailTaken('old@example.org'))->toBeFalse();
});

it('frees the old address of a change that was undone, or never confirmed', function (): void {
    EmailChange::factory()->confirmed()->undone()->create(['previous_email' => 'undone@example.org']);
    EmailChange::factory()->create(['previous_email' => 'pending@example.org']);

    expect(emailTaken('undone@example.org'))->toBeFalse()
        ->and(emailTaken('pending@example.org'))->toBeFalse();
});
