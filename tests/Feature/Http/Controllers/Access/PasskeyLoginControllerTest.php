<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Sleep;
use Illuminate\Testing\TestResponse;
use Made\CmsPackage\Access\Enums\LoginMethod;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Http\Cookies\EditorDevice;
use Made\CmsPackage\Tests\Fixtures\Passkeys\FakeAuthenticator;

const PASSKEY_REFUSED = 'Dat lukte niet. Probeer het opnieuw, of log in met een code.';

beforeEach(function (): void {
    Sleep::fake();
    Notification::fake();
    config(['app.url' => 'https://example.org']);
    $this->editor = Editor::factory()->create(['email' => 'redacteur@example.org', 'name' => 'Sanne de Vries']);
    $this->authenticator = new FakeAuthenticator;
    $this->authenticator->registerFor($this->editor);
});

function startPasskeyLogin(string $email = 'redacteur@example.org'): string
{
    test()->postJson('made-cms/login/email', ['email' => $email])->assertOk();

    $response = test()->postJson('made-cms/login/passkey/options')->assertOk();

    return (string) json_encode($response->json('data.options'));
}

function answerPasskey(string $credential): TestResponse
{
    return test()->postJson('made-cms/login/passkey', ['credential' => $credential]);
}

it('hands the browser options that name no passkey', function (): void {
    test()->postJson('made-cms/login/email', ['email' => 'redacteur@example.org']);

    $this->postJson('made-cms/login/passkey/options')
        ->assertOk()
        ->assertJsonPath('step', 'passkey')
        ->assertJsonPath('data.options.rpId', 'example.org')
        ->assertJsonPath('data.options.userVerification', 'required')
        ->assertJsonPath('data.options.allowCredentials', [])
        ->assertJsonStructure(['step', 'data' => ['options' => ['challenge', 'timeout']], 'csrf_token']);
});

it('hands an unknown address the same options as a known one', function (): void {
    $known = json_decode(startPasskeyLogin(), true);
    $unknown = json_decode(startPasskeyLogin('onbekend@example.org'), true);

    unset($known['challenge'], $unknown['challenge']);

    expect($unknown)->toBe($known);
});

it('asks for the address first', function (): void {
    $this->postJson('made-cms/login/passkey/options')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email' => 'Je sessie is verlopen. Begin opnieuw met je e-mailadres.']);
});

it('logs the editor in with a passkey, remembers the device and counts it as confirmed', function (): void {
    $options = startPasskeyLogin();

    answerPasskey($this->authenticator->get($options))
        ->assertOk()
        ->assertJsonPath('step', 'done')
        ->assertJsonPath('data.editor.first_name', 'Sanne')
        ->assertCookie(EditorDevice::NAME);

    expect(auth('made-cms')->user()?->is($this->editor))->toBeTrue()
        ->and(session('made-cms-package.editor.verified_at'))->toBeInt()
        ->and(session('made-cms-package.login'))->toBeNull();
});

it('remembers that this device logged in with a passkey', function (): void {
    $device = answerPasskey($this->authenticator->get(startPasskeyLogin()))->getCookie(EditorDevice::NAME, decrypt: true);
    auth('made-cms')->logout();

    $this->withCredentials()->withCookie(EditorDevice::NAME, (string) $device?->getValue())
        ->postJson('made-cms/login/email', ['email' => 'redacteur@example.org'])
        ->assertJsonPath('data.preferred', LoginMethod::Passkey->value);
});

it('refuses every passkey that does not log in with one message', function (Closure $answer): void {
    $options = startPasskeyLogin();

    answerPasskey($answer($this, $options))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['credential' => PASSKEY_REFUSED]);

    expect(auth('made-cms')->check())->toBeFalse();
})->with([
    'a passkey that is not stored' => [fn ($test, string $options) => (new FakeAuthenticator)->get($options)],
    'a wrong signature' => [fn ($test, string $options) => $test->authenticator->get($options, ['signature' => true])],
    'another site' => [fn ($test, string $options) => $test->authenticator->get($options, ['origin' => 'https://example.net'])],
    'no passkey at all' => [fn () => 'nonsense'],
    'nothing' => [fn () => ''],
]);

it('answers an unknown address like a passkey that does not log in', function (): void {
    $options = startPasskeyLogin('onbekend@example.org');

    answerPasskey($this->authenticator->get($options))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['credential' => PASSKEY_REFUSED]);
});

it('takes a passkey of another address for nobody', function (): void {
    Editor::factory()->create(['email' => 'ander@example.org']);
    $options = startPasskeyLogin('ander@example.org');

    answerPasskey($this->authenticator->get($options))->assertJsonValidationErrors(['credential' => PASSKEY_REFUSED]);

    expect(auth('made-cms')->check())->toBeFalse();
});

it('takes the options once', function (): void {
    $answer = $this->authenticator->get(startPasskeyLogin());
    answerPasskey($answer)->assertOk();
    auth('made-cms')->logout();
    test()->postJson('made-cms/login/email', ['email' => 'redacteur@example.org']);

    answerPasskey($answer)->assertJsonValidationErrors(['credential' => PASSKEY_REFUSED]);
});

it('takes the options of this browser only, for five minutes', function (): void {
    $this->freezeSecond();
    $options = startPasskeyLogin();
    $this->travel(301)->seconds();

    answerPasskey($this->authenticator->get($options))->assertJsonValidationErrors(['credential' => PASSKEY_REFUSED]);
});

it('forgets the options when the editor starts again with an address', function (): void {
    $options = startPasskeyLogin();
    test()->postJson('made-cms/login/email', ['email' => 'redacteur@example.org']);

    answerPasskey($this->authenticator->get($options))->assertJsonValidationErrors(['credential' => PASSKEY_REFUSED]);
});

it('limits the number of attempts, apart from the password', function (): void {
    startPasskeyLogin();

    foreach (range(1, 10) as $attempt) {
        answerPasskey('nonsense');
    }

    answerPasskey('nonsense')->assertTooManyRequests();
    $this->postJson('made-cms/login/password', ['password' => 'verkeerd'])->assertUnprocessable();
});

it('limits the attempts per address across ip addresses', function (): void {
    startPasskeyLogin();

    foreach (range(1, 50) as $attempt) {
        $this->withServerVariables(['REMOTE_ADDR' => "203.0.113.{$attempt}"])->postJson('made-cms/login/passkey', ['credential' => 'nonsense']);
    }

    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.20'])
        ->postJson('made-cms/login/passkey', ['credential' => 'nonsense'])
        ->assertTooManyRequests();
});

it('says it in English for an English CMS', function (): void {
    config(['made-cms-package.launcher.locale' => 'en']);
    startPasskeyLogin();

    answerPasskey('nonsense')->assertJsonValidationErrors(['credential' => "That didn't work. Try again, or log in with a code."]);
});
