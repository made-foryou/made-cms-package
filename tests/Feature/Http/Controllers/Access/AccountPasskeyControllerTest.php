<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Made\CmsPackage\Access\Actions\StartPasskeyRegistration;
use Made\CmsPackage\Access\Enums\AccountChange;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\Passkey;
use Made\CmsPackage\Access\Notifications\AccountChangedNotification;
use Made\CmsPackage\Tests\Fixtures\Passkeys\FakeAuthenticator;
use Symfony\Component\HttpFoundation\Response;

const SAFARI_ON_MAC = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.2 Safari/605.1.15';

beforeEach(function (): void {
    config(['app.url' => 'https://example.org']);
    Notification::fake();

    $this->editor = Editor::factory()->create(['email' => 'redacteur@example.org']);
    $this->device = new FakeAuthenticator;
});

/**
 * The options for a new passkey, as the script of the window asks them.
 *
 * @return TestResponse<Response>
 */
function askPasskeyOptions(): TestResponse
{
    return test()->postJson('made-cms/account/passkeys/options');
}

/**
 * @return TestResponse<Response>
 */
function sendNewPasskey(string $credential): TestResponse
{
    return test()->withHeader('User-Agent', SAFARI_ON_MAC)->postJson('made-cms/account/passkeys', ['credential' => $credential]);
}

it('hands the options for a new passkey once the editor confirmed it is them', function (): void {
    $other = (new FakeAuthenticator)->registerFor($this->editor);

    $this->actingAs($this->editor, 'made-cms')->withSession(confirmedSession(minutesAgo: 5));

    $options = askPasskeyOptions()->assertOk()->json('options');

    expect($options)->toMatchArray(['attestation' => 'none'])
        ->and($options['rp']['id'])->toBe('example.org')
        ->and($options['user']['name'])->toBe('redacteur@example.org')
        ->and(array_column($options['excludeCredentials'], 'id'))->toBe([$other->credential_id]);
});

it('sends a script that is not confirmed to the window that asks it, without options', function (): void {
    $this->actingAs($this->editor, 'made-cms')
        ->postJson('made-cms/account/passkeys/options')
        ->assertStatus(409)
        ->assertExactJson(['redirect' => route('made-cms-package.account', ['venster' => 'bevestigen', 'voor' => 'passkey']).'#made-cms-inloggen']);
});

it('says why no passkey can be added', function (string $failure, Closure $arrange): void {
    $arrange($this->editor);

    $this->actingAs($this->editor, 'made-cms')
        ->withSession(confirmedSession())
        ->postJson('made-cms/account/passkeys/options')
        ->assertStatus(422)
        ->assertExactJson(['failure' => $failure]);
})->with([
    'ten already' => ['too_many', fn (Editor $editor) => Passkey::factory()->for($editor)->count(StartPasskeyRegistration::MAX_PASSKEYS)->create()],
    'a site on an ip address' => ['unsupported', fn () => config(['app.url' => 'http://192.0.2.10'])],
]);

it('adds the passkey with a name after the browser, mails it and opens the window of its name', function (): void {
    $this->actingAs($this->editor, 'made-cms')->withSession(confirmedSession());
    $options = json_encode(askPasskeyOptions()->json('options'), JSON_THROW_ON_ERROR);

    $response = sendNewPasskey($this->device->create($options))->assertCreated();

    $passkey = Passkey::query()->sole();

    expect($passkey->name)->toBe('Safari op Mac')
        ->and($passkey->credential_id)->toBe($this->device->id())
        ->and($response->json('redirect'))->toBe(route('made-cms-package.account', ['venster' => 'passkey-naam', 'passkey' => $passkey->id]).'#made-cms-inloggen');

    Notification::assertSentOnDemand(AccountChangedNotification::class, fn (AccountChangedNotification $notification): bool => $notification->change === AccountChange::PasskeyAdded && $notification->passkey === 'Safari op Mac');

    $this->get($response->json('redirect'))
        ->assertSee('Gelukt. Geef hem een naam')
        ->assertSee('De passkey is gemaakt en hoort nu bij je account.')
        ->assertSee('value="Safari op Mac"', false)
        ->assertSee('Opslaan en sluiten');
});

it('takes the options once', function (): void {
    $this->actingAs($this->editor, 'made-cms')->withSession(confirmedSession());
    $options = json_encode(askPasskeyOptions()->json('options'), JSON_THROW_ON_ERROR);

    sendNewPasskey($this->device->create($options))->assertCreated();
    sendNewPasskey((new FakeAuthenticator)->create($options))->assertStatus(422)->assertExactJson(['failure' => 'invalid']);

    expect(Passkey::query()->count())->toBe(1);
});

it('refuses a passkey that does not check out, without adding it', function (array $faults): void {
    $this->actingAs($this->editor, 'made-cms')->withSession(confirmedSession());
    $options = json_encode(askPasskeyOptions()->json('options'), JSON_THROW_ON_ERROR);

    sendNewPasskey($this->device->create($options, $faults))->assertStatus(422)->assertExactJson(['failure' => 'invalid']);

    expect(Passkey::query()->count())->toBe(0);
    Notification::assertNothingSent();
})->with([
    'another challenge' => [['challenge' => 'b3RoZXI']],
    'another site' => [['origin' => 'https://example.com']],
    'no fingerprint, face or pin' => [['verified' => false]],
]);

it('says a passkey of this device is there already', function (): void {
    $this->actingAs($this->editor, 'made-cms')->withSession(confirmedSession());
    $this->device->registerFor($this->editor);
    $options = json_encode(askPasskeyOptions()->json('options'), JSON_THROW_ON_ERROR);

    sendNewPasskey($this->device->create($options))->assertStatus(422)->assertExactJson(['failure' => 'exists']);
});

it('refuses an answer that is no passkey', function (mixed $credential): void {
    $this->actingAs($this->editor, 'made-cms')->withSession(confirmedSession());
    askPasskeyOptions();

    $this->postJson('made-cms/account/passkeys', ['credential' => $credential])->assertStatus(422);

    expect(Passkey::query()->count())->toBe(0);
})->with(['nothing' => [''], 'a list' => [['a']], 'too long' => [str_repeat('a', 16385)]]);

it('asks to confirm again before a passkey is added when the login got older', function (): void {
    $this->actingAs($this->editor, 'made-cms')->withSession(confirmedSession(minutesAgo: 16))
        ->postJson('made-cms/account/passkeys', ['credential' => '{}'])
        ->assertStatus(409);
});

it('renames a passkey of the editor, back at the card Inloggen, which says it once', function (): void {
    $passkey = Passkey::factory()->for($this->editor)->create(['name' => 'Safari op Mac']);

    $this->actingAs($this->editor, 'made-cms')
        ->put('made-cms/account/passkeys/'.$passkey->id, ['name' => '  Laptop thuis '])
        ->assertRedirect('/made-cms/account#made-cms-inloggen');

    expect($passkey->fresh()?->name)->toBe('Laptop thuis');

    $this->get('made-cms/account')->assertSee('De naam is gewijzigd in ‘Laptop thuis’.');
    $this->get('made-cms/account')->assertDontSee('De naam is gewijzigd');
    Notification::assertNothingSent();
});

it('says the new passkey is added once it has its name, marked new in the list', function (): void {
    $this->actingAs($this->editor, 'made-cms')->withSession(confirmedSession());
    $options = json_encode(askPasskeyOptions()->json('options'), JSON_THROW_ON_ERROR);
    sendNewPasskey($this->device->create($options));
    $passkey = Passkey::query()->sole();

    $this->put('made-cms/account/passkeys/'.$passkey->id, ['name' => 'Laptop thuis'])
        ->assertRedirect('/made-cms/account#made-cms-inloggen');

    $this->get('made-cms/account')
        ->assertSee('Je passkey ‘Laptop thuis’ is toegevoegd. Vanaf nu kun je ermee inloggen. Er is een mail onderweg naar redacteur@example.org.')
        ->assertSeeInOrder(['Laptop thuis', 'Nieuw', 'Zojuist toegevoegd']);
});

it('asks a name for the passkey', function (): void {
    $passkey = Passkey::factory()->for($this->editor)->create(['name' => 'Safari op Mac']);

    $this->actingAs($this->editor, 'made-cms')
        ->put('made-cms/account/passkeys/'.$passkey->id, ['name' => '   '])
        ->assertRedirect('/made-cms/account?venster=passkey-naam&passkey='.$passkey->id.'#made-cms-inloggen')
        ->assertSessionHasErrors(['name' => 'Geef de passkey een naam.']);

    expect($passkey->fresh()?->name)->toBe('Safari op Mac');
});

it('renames no passkey of another editor', function (): void {
    $passkey = Passkey::factory()->create(['name' => 'Van een ander']);

    $this->actingAs($this->editor, 'made-cms')
        ->put('made-cms/account/passkeys/'.$passkey->id, ['name' => 'Van mij'])
        ->assertRedirect('/made-cms/account#made-cms-inloggen');

    expect($passkey->fresh()?->name)->toBe('Van een ander');
});

it('removes a passkey of the editor, mails it and says it once', function (): void {
    $passkey = Passkey::factory()->for($this->editor)->create(['name' => 'Telefoon']);

    $this->actingAs($this->editor, 'made-cms')
        ->withSession(confirmedSession(minutesAgo: 5))
        ->delete('made-cms/account/passkeys/'.$passkey->id)
        ->assertRedirect('/made-cms/account#made-cms-inloggen');

    expect(Passkey::query()->count())->toBe(0);
    Notification::assertSentOnDemand(AccountChangedNotification::class, fn (AccountChangedNotification $notification): bool => $notification->change === AccountChange::PasskeyRemoved && $notification->passkey === 'Telefoon');

    $this->get('made-cms/account')->assertSee('De passkey ‘Telefoon’ is verwijderd. Je kunt er niet meer mee inloggen. Er is een mail onderweg.');
});

it('asks first to confirm before a passkey is removed, keeping which one', function (): void {
    $passkey = Passkey::factory()->for($this->editor)->create();

    $this->actingAs($this->editor, 'made-cms')
        ->delete('made-cms/account/passkeys/'.$passkey->id)
        ->assertRedirect('/made-cms/account?venster=bevestigen&voor=passkey-verwijderen&passkey='.$passkey->id.'#made-cms-inloggen');

    expect(Passkey::query()->count())->toBe(1);
});

it('removes no passkey of another editor', function (): void {
    $passkey = Passkey::factory()->create();

    $this->actingAs($this->editor, 'made-cms')
        ->withSession(confirmedSession())
        ->delete('made-cms/account/passkeys/'.$passkey->id)
        ->assertRedirect('/made-cms/account#made-cms-inloggen');

    expect(Passkey::query()->count())->toBe(1);
    Notification::assertNothingSent();
});

it('leads a guest to the login page', function (string $method, string $uri): void {
    $this->call($method, $uri)->assertRedirect();

    expect(Passkey::query()->count())->toBe(0);
})->with([
    'options' => ['POST', 'made-cms/account/passkeys/options'],
    'add' => ['POST', 'made-cms/account/passkeys'],
    'rename' => ['PUT', 'made-cms/account/passkeys/1'],
    'remove' => ['DELETE', 'made-cms/account/passkeys/1'],
]);
