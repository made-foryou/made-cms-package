<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Made\CmsPackage\Access\Actions\AddPasskey;
use Made\CmsPackage\Access\Actions\StartPasskeyRegistration;
use Made\CmsPackage\Access\Data\PasskeyRegistration;
use Made\CmsPackage\Access\Data\PasskeyRegistrationStart;
use Made\CmsPackage\Access\Enums\PasskeyFailure;
use Made\CmsPackage\Access\Events\PasskeyAdded;
use Made\CmsPackage\Access\Exceptions\PasskeyRejected;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\Passkey;
use Made\CmsPackage\Tests\Fixtures\Passkeys\FakeAuthenticator;

beforeEach(function (): void {
    config(['app.url' => 'https://example.org']);
    Event::fake([PasskeyAdded::class]);
});

/**
 * @param  array{challenge?: string, origin?: string, rp?: string, verified?: bool, type?: string}  $faults
 */
function addPasskey(Editor $editor, ?FakeAuthenticator $authenticator = null, array $faults = [], string $name = 'Safari op Mac', ?string $options = null): Passkey
{
    $options ??= StartPasskeyRegistration::run(new PasskeyRegistrationStart($editor));
    $authenticator ??= new FakeAuthenticator;

    return AddPasskey::run(new PasskeyRegistration(
        editor: $editor,
        options: $options,
        answer: $authenticator->create($options, $faults),
        name: $name,
        userAgent: 'Safari',
    ));
}

it('stores the passkey the browser made, with its name', function (): void {
    $editor = Editor::factory()->create();
    $authenticator = new FakeAuthenticator;

    $passkey = addPasskey($editor, $authenticator, name: '  Laptop thuis ');

    expect($passkey->editor_id)->toBe($editor->id)
        ->and($passkey->credential_id)->toBe($authenticator->id())
        ->and($passkey->credential_hash)->toBe(hash('sha256', $authenticator->id()))
        ->and($passkey->name)->toBe('Laptop thuis')
        ->and($passkey->last_used_at)->toBeNull()
        ->and(json_decode($passkey->record, true))->toHaveKey('counter', 0);
});

it('cuts a long name short', function (): void {
    $passkey = addPasskey(Editor::factory()->create(), name: str_repeat('a', 80));

    expect(mb_strlen($passkey->name))->toBe(60);
});

it('mails the editor that a passkey was added, with its name and the device', function (): void {
    $editor = Editor::factory()->create();

    addPasskey($editor, name: 'Safari op Mac');

    Event::assertDispatched(PasskeyAdded::class, fn (PasskeyAdded $event): bool => $event->editor->is($editor)
        && $event->name === 'Safari op Mac' && $event->userAgent === 'Safari');
});

it('refuses a passkey that does not answer the options', function (array $faults): void {
    $editor = Editor::factory()->create();

    expect(fn () => addPasskey($editor, faults: $faults))
        ->toThrow(fn (PasskeyRejected $e) => expect($e->failure)->toBe(PasskeyFailure::Invalid));

    expect(Passkey::query()->exists())->toBeFalse();
    Event::assertNotDispatched(PasskeyAdded::class);
})->with([
    'another challenge' => [['challenge' => 'AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA']],
    'another site' => [['origin' => 'https://example.net']],
    'another domain for the passkey' => [['rp' => 'example.net']],
    'not unlocked by the editor' => [['verified' => false]],
]);

it('refuses a passkey made for the options of another editor', function (): void {
    $other = Editor::factory()->create();
    $options = StartPasskeyRegistration::run(new PasskeyRegistrationStart($other));

    expect(fn () => addPasskey(Editor::factory()->create(), options: $options))
        ->toThrow(fn (PasskeyRejected $e) => expect($e->failure)->toBe(PasskeyFailure::Invalid));
});

it('refuses a passkey that is stored already', function (): void {
    $editor = Editor::factory()->create();
    $authenticator = new FakeAuthenticator;
    addPasskey($editor, $authenticator);

    expect(fn () => addPasskey($editor, $authenticator))
        ->toThrow(fn (PasskeyRejected $e) => expect($e->failure)->toBe(PasskeyFailure::Exists));

    expect(Passkey::query()->count())->toBe(1);
});

it('refuses an eleventh passkey, also when the browser made it already', function (): void {
    $editor = Editor::factory()->create();
    $options = StartPasskeyRegistration::run(new PasskeyRegistrationStart($editor));
    Passkey::factory()->for($editor)->count(10)->create();

    expect(fn () => addPasskey($editor, options: $options))
        ->toThrow(fn (PasskeyRejected $e) => expect($e->failure)->toBe(PasskeyFailure::TooMany));

    expect(Passkey::query()->ofEditor($editor->id)->count())->toBe(10);
});
