<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;
use Made\CmsPackage\Access\Actions\CheckPassword;
use Made\CmsPackage\Access\Data\PasswordCandidate;
use Made\CmsPackage\Access\Enums\PasswordRequirement;
use Made\CmsPackage\Access\Models\Editor;

beforeEach(function (): void {
    config()->set('made-cms-package.passwords.uncompromised', true);
    $this->editor = Editor::factory()->make(['name' => 'Sanne de Vries', 'email' => 'sanne@example.org']);
});

function failedRequirements(Editor $editor, string $password): array
{
    return CheckPassword::run(new PasswordCandidate($editor, $password));
}

/**
 * Answers the range search of Have I Been Pwned as if this password was found in a breach.
 */
function breached(string $password): void
{
    $hash = strtoupper(sha1($password));

    Http::fake([
        'api.pwnedpasswords.com/range/'.substr($hash, 0, 5) => Http::response(substr($hash, 5).":42\r\n0018A45C4D1DEF81644B54AB7F969B88D65:1"),
        'api.pwnedpasswords.com/*' => Http::response(''),
    ]);
}

it('asks for at least twelve characters and at most 72 bytes', function (string $password, array $failed): void {
    config()->set('made-cms-package.passwords.uncompromised', false);

    expect(failedRequirements($this->editor, $password))->toBe($failed);
})->with([
    'eleven characters' => ['elf-tekens!', [PasswordRequirement::MinimumLength]],
    'twelve characters' => ['twaalf tekst', []],
    'twelve accented characters' => [str_repeat('é', 12), []],
    '72 bytes' => [str_repeat('a', 72), []],
    '73 bytes' => [str_repeat('a', 73), [PasswordRequirement::MaximumLength]],
    'forty accented characters, 80 bytes' => [str_repeat('é', 40), [PasswordRequirement::MaximumLength]],
]);

it('refuses the name or e-mail address of the editor, whatever the capitals or spaces', function (string $password): void {
    config()->set('made-cms-package.passwords.uncompromised', false);

    expect(failedRequirements($this->editor, $password))->toBe([PasswordRequirement::NotNameOrEmail]);
})->with([
    'the name' => 'Sanne de Vries',
    'the name in capitals without spaces' => 'SANNEDEVRIES',
    'the e-mail address' => 'sanne@example.org',
    'the e-mail address with spaces around it' => '  Sanne@Example.org  ',
]);

it('accepts a long sentence that holds the name', function (): void {
    config()->set('made-cms-package.passwords.uncompromised', false);

    expect(failedRequirements($this->editor, 'Sanne de Vries fietst elke dag'))->toBe([]);
});

it('refuses a password that is in a known breach, asking only the first five characters of its hash', function (): void {
    breached('wachtwoord123');

    expect(failedRequirements($this->editor, 'wachtwoord123'))->toBe([PasswordRequirement::NotBreached]);

    Http::assertSent(fn ($request): bool => $request->url() === 'https://api.pwnedpasswords.com/range/'.substr(strtoupper(sha1('wachtwoord123')), 0, 5));
});

it('accepts a password that is in no known breach', function (): void {
    breached('wachtwoord123');

    expect(failedRequirements($this->editor, 'een lange zin die nergens staat'))->toBe([]);
});

it('accepts a password when the breach check does not answer', function (): void {
    Http::fake(['api.pwnedpasswords.com/*' => Http::response('', 503)]);

    expect(failedRequirements($this->editor, 'een lange zin die nergens staat'))->toBe([]);
});

it('asks nobody when the breach check is turned off', function (): void {
    config()->set('made-cms-package.passwords.uncompromised', false);
    Http::fake();

    expect(failedRequirements($this->editor, 'wachtwoord123'))->toBe([]);

    Http::assertNothingSent();
});

it('names every requirement a password has to meet, without the breach check when it is off', function (): void {
    expect(CheckPassword::make()->requirements())->toBe([
        PasswordRequirement::MinimumLength,
        PasswordRequirement::MaximumLength,
        PasswordRequirement::NotNameOrEmail,
        PasswordRequirement::NotBreached,
    ]);

    config()->set('made-cms-package.passwords.uncompromised', false);

    expect(CheckPassword::make()->requirements())->not->toContain(PasswordRequirement::NotBreached);
});
