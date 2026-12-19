<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Made\CmsPackage\Access\Actions\RemovePasskey;
use Made\CmsPackage\Access\Data\PasskeyRemoval;
use Made\CmsPackage\Access\Enums\PasskeyFailure;
use Made\CmsPackage\Access\Events\PasskeyRemoved;
use Made\CmsPackage\Access\Exceptions\PasskeyRejected;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\Passkey;

beforeEach(function (): void {
    Event::fake([PasskeyRemoved::class]);
});

it('removes a passkey of the editor and keeps the others', function (): void {
    $editor = Editor::factory()->create();
    $passkey = Passkey::factory()->for($editor)->create();
    $other = Passkey::factory()->for($editor)->create();

    RemovePasskey::run(new PasskeyRemoval(editor: $editor, passkeyId: $passkey->id, userAgent: null));

    expect(Passkey::query()->ofEditor($editor->id)->pluck('id')->all())->toBe([$other->id]);
});

it('logs nobody out', function (): void {
    $editor = Editor::factory()->create(['remember_token' => 'remembered-elsewhere', 'sessions_valid_from' => null]);
    $passkey = Passkey::factory()->for($editor)->create();

    RemovePasskey::run(new PasskeyRemoval(editor: $editor, passkeyId: $passkey->id, userAgent: null));

    expect($editor->fresh()?->remember_token)->toBe('remembered-elsewhere')
        ->and($editor->fresh()?->sessions_valid_from)->toBeNull();
});

it('mails the editor which passkey was removed and where', function (): void {
    $editor = Editor::factory()->create();
    $passkey = Passkey::factory()->for($editor)->create(['name' => 'Telefoon']);

    RemovePasskey::run(new PasskeyRemoval(editor: $editor, passkeyId: $passkey->id, userAgent: 'Firefox'));

    Event::assertDispatched(PasskeyRemoved::class, fn (PasskeyRemoved $event): bool => $event->editor->is($editor)
        && $event->name === 'Telefoon' && $event->left === 0 && $event->userAgent === 'Firefox');
});

it('counts the passkeys that are left for the mail', function (): void {
    $editor = Editor::factory()->create();
    $passkey = Passkey::factory()->for($editor)->create();
    Passkey::factory()->for($editor)->count(2)->create();

    RemovePasskey::run(new PasskeyRemoval(editor: $editor, passkeyId: $passkey->id, userAgent: null));

    Event::assertDispatched(PasskeyRemoved::class, fn (PasskeyRemoved $event): bool => $event->left === 2);
});

it('never removes a passkey of another editor', function (): void {
    $passkey = Passkey::factory()->create();

    expect(fn () => RemovePasskey::run(new PasskeyRemoval(editor: Editor::factory()->create(), passkeyId: $passkey->id, userAgent: null)))
        ->toThrow(fn (PasskeyRejected $e) => expect($e->failure)->toBe(PasskeyFailure::Unknown));

    expect(Passkey::query()->whereKey($passkey->id)->exists())->toBeTrue();
    Event::assertNotDispatched(PasskeyRemoved::class);
});
