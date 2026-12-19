<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Made\CmsPackage\Access\Actions\RenamePasskey;
use Made\CmsPackage\Access\Data\PasskeyRename;
use Made\CmsPackage\Access\Enums\PasskeyFailure;
use Made\CmsPackage\Access\Events\PasskeyAdded;
use Made\CmsPackage\Access\Events\PasskeyRemoved;
use Made\CmsPackage\Access\Exceptions\PasskeyRejected;
use Made\CmsPackage\Access\Models\Passkey;

it('gives a passkey of the editor a new name', function (): void {
    $passkey = Passkey::factory()->create(['name' => 'Safari op Mac']);

    $renamed = RenamePasskey::run(new PasskeyRename(editorId: $passkey->editor_id, passkeyId: $passkey->id, name: ' Laptop thuis '));

    expect($renamed->name)->toBe('Laptop thuis')
        ->and($passkey->fresh()?->name)->toBe('Laptop thuis');
});

it('cuts a long name short', function (): void {
    $passkey = Passkey::factory()->create();

    RenamePasskey::run(new PasskeyRename(editorId: $passkey->editor_id, passkeyId: $passkey->id, name: str_repeat('b', 75)));

    expect(mb_strlen((string) $passkey->fresh()?->name))->toBe(60);
});

it('mails nothing, because a name changes nothing about logging in', function (): void {
    Event::fake([PasskeyAdded::class, PasskeyRemoved::class]);
    $passkey = Passkey::factory()->create();

    RenamePasskey::run(new PasskeyRename(editorId: $passkey->editor_id, passkeyId: $passkey->id, name: 'Telefoon'));

    Event::assertNothingDispatched();
});

it('never renames a passkey of another editor', function (): void {
    $passkey = Passkey::factory()->create(['name' => 'Safari op Mac']);
    $other = Passkey::factory()->create();

    expect(fn () => RenamePasskey::run(new PasskeyRename(editorId: $other->editor_id, passkeyId: $passkey->id, name: 'Van mij')))
        ->toThrow(fn (PasskeyRejected $e) => expect($e->failure)->toBe(PasskeyFailure::Unknown));

    expect($passkey->fresh()?->name)->toBe('Safari op Mac');
});
