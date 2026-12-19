<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Sleep;
use Made\CmsPackage\Access\Actions\AddPasskey;
use Made\CmsPackage\Access\Actions\LogInWithPasskey;
use Made\CmsPackage\Access\Actions\StartPasskeyLogin;
use Made\CmsPackage\Access\Actions\StartPasskeyRegistration;
use Made\CmsPackage\Access\Data\PasskeyLogin;
use Made\CmsPackage\Access\Data\PasskeyRegistration;
use Made\CmsPackage\Access\Data\PasskeyRegistrationStart;
use Made\CmsPackage\Access\Enums\LoginMethod;
use Made\CmsPackage\Access\Enums\LoginStatus;
use Made\CmsPackage\Access\Events\EditorLoggedIn;
use Made\CmsPackage\Access\Events\PasskeyAdded;
use Made\CmsPackage\Access\Exceptions\PasskeyLoginRejected;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\Passkey;
use Made\CmsPackage\Tests\Fixtures\Passkeys\FakeAuthenticator;

beforeEach(function (): void {
    Sleep::fake();
    Event::fake([PasskeyAdded::class]);
    config(['app.url' => 'https://example.org']);
    $this->editor = Editor::factory()->create(['email' => 'redacteur@example.org']);
    $this->authenticator = new FakeAuthenticator;
    $options = StartPasskeyRegistration::run(new PasskeyRegistrationStart($this->editor));
    $this->passkey = AddPasskey::run(new PasskeyRegistration($this->editor, $options, $this->authenticator->create($options), 'Safari op Mac', null));
});

/**
 * @param  array{challenge?: string, origin?: string, rp?: string, verified?: bool, type?: string, signature?: bool, userHandle?: string}  $faults
 */
function passkeyLogin(FakeAuthenticator $authenticator, string $email = 'redacteur@example.org', array $faults = [], ?string $options = null): PasskeyLogin
{
    $options ??= StartPasskeyLogin::run();

    return new PasskeyLogin(email: $email, options: $options, answer: $authenticator->get($options, $faults));
}

it('logs the editor in with a passkey, without a code from the app', function (): void {
    $editor = Editor::factory()->withTwoFactor()->create(['email' => 'tweestaps@example.org']);
    $authenticator = new FakeAuthenticator;
    $options = StartPasskeyRegistration::run(new PasskeyRegistrationStart($editor));
    AddPasskey::run(new PasskeyRegistration($editor, $options, $authenticator->create($options), 'Telefoon', null));

    $result = LogInWithPasskey::run(passkeyLogin($authenticator, 'tweestaps@example.org'));

    expect($result->status)->toBe(LoginStatus::LoggedIn)
        ->and($result->method)->toBe(LoginMethod::Passkey)
        ->and($result->editor->is($editor))->toBeTrue()
        ->and(auth('made-cms')->user()?->is($editor))->toBeTrue();
});

it('keeps the editor logged in, as after a code', function (): void {
    LogInWithPasskey::run(passkeyLogin($this->authenticator));

    expect($this->editor->fresh()?->getRememberToken())->not->toBeEmpty();
});

it('notes when the passkey was used and keeps its counter, without moving when it changed', function (): void {
    $this->freezeSecond();
    $updated = $this->passkey->fresh()?->updated_at;
    $this->travel(1)->hour();
    $this->authenticator->signCount = 7;

    LogInWithPasskey::run(passkeyLogin($this->authenticator));

    $stored = $this->passkey->fresh();

    expect($stored?->last_used_at?->equalTo(now()))->toBeTrue()
        ->and($stored?->updated_at?->equalTo($updated))->toBeTrue()
        ->and(json_decode((string) $stored?->record, true))->toHaveKey('counter', 7);
});

it('takes the address in any case and with spaces around it', function (): void {
    $result = LogInWithPasskey::run(passkeyLogin($this->authenticator, ' Redacteur@Example.org '));

    expect($result->editor->is($this->editor))->toBeTrue();
});

it('refuses every failure in the same way and logs nobody in', function (Closure $login): void {
    Event::fake([EditorLoggedIn::class]);

    expect(fn () => LogInWithPasskey::run($login($this)))->toThrow(PasskeyLoginRejected::class);

    expect(auth('made-cms')->check())->toBeFalse();
    Event::assertNotDispatched(EditorLoggedIn::class);
})->with([
    'an address without an account' => [fn ($test) => passkeyLogin($test->authenticator, 'onbekend@example.org')],
    'a passkey of another address' => [function ($test) {
        Editor::factory()->create(['email' => 'ander@example.org']);

        return passkeyLogin($test->authenticator, 'ander@example.org');
    }],
    'a passkey that is not stored' => [fn () => passkeyLogin(new FakeAuthenticator)],
    'another challenge' => [fn ($test) => passkeyLogin($test->authenticator, faults: ['challenge' => 'AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA'])],
    'another site' => [fn ($test) => passkeyLogin($test->authenticator, faults: ['origin' => 'https://example.net'])],
    'another domain for the passkey' => [fn ($test) => passkeyLogin($test->authenticator, faults: ['rp' => 'example.net'])],
    'not unlocked by the editor' => [fn ($test) => passkeyLogin($test->authenticator, faults: ['verified' => false])],
    'a wrong signature' => [fn ($test) => passkeyLogin($test->authenticator, faults: ['signature' => true])],
    'another user' => [fn ($test) => passkeyLogin($test->authenticator, faults: ['userHandle' => str_repeat('x', 32)])],
    'no passkey at all' => [fn () => new PasskeyLogin(email: 'redacteur@example.org', options: StartPasskeyLogin::run(), answer: '{"id":"x"}')],
    'options that are no options' => [fn ($test) => new PasskeyLogin(email: 'redacteur@example.org', options: 'nonsense', answer: $test->authenticator->get(StartPasskeyLogin::run()))],
]);

it('refuses a passkey whose counter went back, as a copy does', function (): void {
    $this->authenticator->signCount = 5;
    LogInWithPasskey::run(passkeyLogin($this->authenticator));
    auth('made-cms')->logout();
    $this->authenticator->signCount = 3;

    expect(fn () => LogInWithPasskey::run(passkeyLogin($this->authenticator)))->toThrow(PasskeyLoginRejected::class);

    expect(json_decode((string) $this->passkey->fresh()?->record, true))->toHaveKey('counter', 5);
});

it('refuses a passkey removed in the meantime', function (): void {
    $login = passkeyLogin($this->authenticator);
    Passkey::query()->whereKey($this->passkey->id)->delete();

    expect(fn () => LogInWithPasskey::run($login))->toThrow(PasskeyLoginRejected::class);
});

it('asks the browser for any passkey of the site, so the answer never tells whether an address has one', function (): void {
    $options = json_decode(StartPasskeyLogin::run(), true, flags: JSON_THROW_ON_ERROR);

    expect($options['allowCredentials'] ?? [])->toBe([])
        ->and($options['rpId'])->toBe('example.org')
        ->and($options['userVerification'])->toBe('required');
});
