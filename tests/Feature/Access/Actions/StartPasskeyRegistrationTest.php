<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Actions\StartPasskeyRegistration;
use Made\CmsPackage\Access\Data\PasskeyRegistrationStart;
use Made\CmsPackage\Access\Enums\PasskeyFailure;
use Made\CmsPackage\Access\Exceptions\PasskeyRejected;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\Passkey;

beforeEach(function (): void {
    config(['app.url' => 'https://example.org', 'app.name' => 'Voorbeeldclub']);
});

/**
 * @return array<string, mixed>
 */
function startedRegistration(Editor $editor): array
{
    $options = json_decode(StartPasskeyRegistration::run(new PasskeyRegistrationStart($editor)), true, flags: JSON_THROW_ON_ERROR);

    return is_array($options) ? $options : [];
}

it('asks the browser for a passkey of the editor, named by the address', function (): void {
    $editor = Editor::factory()->create(['name' => 'Sanne de Vries', 'email' => 'sanne@example.org']);

    $options = startedRegistration($editor);

    expect($options['user']['name'])->toBe('sanne@example.org')
        ->and($options['user']['displayName'])->toBe('Sanne de Vries')
        ->and($options['rp']['id'])->toBe('example.org');
});

it('gives every passkey of an editor the same user handle, which names neither the id nor the address', function (): void {
    $editor = Editor::factory()->create(['email' => 'sanne@example.org']);

    $handle = startedRegistration($editor)['user']['id'];
    $decoded = (string) base64_decode(strtr($handle, '-_', '+/'));

    expect(startedRegistration($editor)['user']['id'])->toBe($handle)
        ->and(startedRegistration(Editor::factory()->create())['user']['id'])->not->toBe($handle)
        ->and(strlen($decoded))->toBe(32)
        ->and($decoded)->not->toContain('sanne')
        ->and($decoded)->not->toContain((string) $editor->id);
});

it('refuses a second passkey on a device that holds one of the editor already', function (): void {
    $editor = Editor::factory()->create();
    $first = Passkey::factory()->for($editor)->create();
    $second = Passkey::factory()->for($editor)->create();
    Passkey::factory()->create();

    $excluded = array_column(startedRegistration($editor)['excludeCredentials'], 'id');

    expect($excluded)->toEqualCanonicalizing([$first->credential_id, $second->credential_id]);
});

it('refuses an eleventh passkey before the browser asks anything', function (): void {
    $editor = Editor::factory()->create();
    Passkey::factory()->for($editor)->count(10)->create();

    expect(fn () => startedRegistration($editor))
        ->toThrow(fn (PasskeyRejected $e) => expect($e->failure)->toBe(PasskeyFailure::TooMany));
});

it('refuses on a site where no browser can make a passkey', function (): void {
    config(['app.url' => 'http://127.0.0.1:8000']);

    expect(fn () => startedRegistration(Editor::factory()->create()))
        ->toThrow(fn (PasskeyRejected $e) => expect($e->failure)->toBe(PasskeyFailure::Unsupported));
});
