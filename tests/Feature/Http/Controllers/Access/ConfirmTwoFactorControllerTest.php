<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;
use Made\CmsPackage\Access\Enums\AccountChange;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Notifications\AccountChangedNotification;
use PragmaRX\Google2FA\Google2FA;

beforeEach(function (): void {
    Notification::fake();
    config(['made-cms-package.two_factor.recovery_codes' => 8]);
});

/**
 * Opens the window Aanzetten as the editor, confirmed, and gives the key it shows.
 */
function startTwoFactor(Editor $editor): string
{
    return shownTwoFactorKey(test()->actingAs($editor, 'made-cms')->withSession(confirmedSession())->get('made-cms/account?venster=tweestaps'));
}

it('turns two factor on with a right code from the app, and shows the recovery codes once', function (Role $role): void {
    $editor = Editor::factory()->withRoles($role)->create();
    $secret = startTwoFactor($editor);

    $this->post('made-cms/account/two-factor', ['code' => (new Google2FA)->getCurrentOtp($secret)])
        ->assertRedirect('/made-cms/account?venster=herstelcodes#made-cms-inloggen');

    $fresh = $editor->fresh();

    expect($fresh?->two_factor_secret)->toBe($secret)
        ->and($fresh?->two_factor_confirmed_at)->not->toBeNull();

    Notification::assertSentOnDemand(AccountChangedNotification::class, fn (AccountChangedNotification $notification): bool => $notification->change === AccountChange::TwoFactorEnabled);

    $response = $this->actingAs($fresh ?? $editor, 'made-cms')
        ->get('made-cms/account?venster=herstelcodes')
        ->assertOk()
        ->assertSeeInOrder([
            'Tweestapsverificatie · stap 2 van 2',
            'Bewaar je herstelcodes',
            'Tweestapsverificatie staat aan. Je krijgt er een mail over; bewaar je herstelcodes goed.',
            'Raak je je telefoon kwijt, dan kom je met één van deze codes binnen. Elke code werkt één keer. Bewaar ze ergens anders dan op je telefoon.',
            'Kopiëren',
            'Downloaden als tekst',
            'Afdrukken',
            'Ik heb de codes ergens veilig bewaard, niet alleen op dit scherm.',
            'Klaar, tweestaps staat aan',
        ])
        ->assertSee('download="herstelcodes.txt"', false)
        ->assertSee('href="data:text/plain;charset=utf-8,', false)
        ->assertSee('required', false);

    $codes = shownRecoveryCodes($response);

    expect($codes)->toHaveCount(8)
        ->and(array_map(fn (string $code): string => hash('sha256', $code), $codes))->toBe($fresh?->two_factor_recovery_codes);

    $this->get('made-cms/account?venster=herstelcodes')
        ->assertDontSee($codes[0])
        ->assertSee('Herstelcodes zie je maar één keer');
})->with(Role::cases());

it('makes the next window Aanzetten start with a new key once two factor went on and off again', function (): void {
    $editor = Editor::factory()->create();
    $secret = startTwoFactor($editor);

    $this->post('made-cms/account/two-factor', ['code' => (new Google2FA)->getCurrentOtp($secret)]);
    $this->actingAs($editor->fresh() ?? $editor, 'made-cms')->delete('made-cms/account/two-factor');

    expect(startTwoFactor($editor->fresh() ?? $editor))->not->toBe($secret);
});

it('refuses a wrong code back in the window, which keeps the same key', function (string $code, string $message): void {
    $editor = Editor::factory()->create();
    $secret = startTwoFactor($editor);

    $this->post('made-cms/account/two-factor', ['code' => $code])
        ->assertRedirect('/made-cms/account?venster=tweestaps#made-cms-inloggen')
        ->assertSessionHasErrors(['code' => $message]);

    expect($editor->fresh()?->two_factor_secret)->toBeNull()
        ->and(shownTwoFactorKey($this->get('made-cms/account?venster=tweestaps')))->toBe($secret);

    Notification::assertNothingSent();
})->with([
    'a wrong code' => ['000000', 'Die code klopt niet. De code in je app verandert elke 30 seconden; neem de nieuwste.'],
    'too short' => ['123', 'Vul de zes cijfers uit je app in.'],
    'empty' => ['', 'Vul de zes cijfers uit je app in.'],
]);

it('refuses a code without a key started in this browser, and the window shows a new one', function (): void {
    $editor = Editor::factory()->create();

    $this->actingAs($editor, 'made-cms')
        ->withSession(confirmedSession())
        ->post('made-cms/account/two-factor', ['code' => (new Google2FA)->getCurrentOtp('JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP')])
        ->assertRedirect('/made-cms/account?venster=tweestaps#made-cms-inloggen')
        ->assertSessionHasErrors(['code' => 'Die code hoort bij een sleutel die niet meer geldt. Scan de nieuwe code en probeer het opnieuw.']);

    expect($editor->fresh()?->two_factor_secret)->toBeNull();
});

it('never turns two factor on with the key another editor started in the same browser', function (): void {
    $secret = startTwoFactor(Editor::factory()->create());
    $other = Editor::factory()->create();

    $this->actingAs($other, 'made-cms')
        ->post('made-cms/account/two-factor', ['code' => (new Google2FA)->getCurrentOtp($secret)])
        ->assertSessionHasErrors('code');

    expect($other->fresh()?->two_factor_secret)->toBeNull();
});

it('asks first to confirm when the login is older than 15 minutes, and turns nothing on', function (): void {
    $editor = Editor::factory()->create();
    $secret = startTwoFactor($editor);
    $this->travel(16)->minutes();

    $this->post('made-cms/account/two-factor', ['code' => (new Google2FA)->getCurrentOtp($secret)])
        ->assertRedirect('/made-cms/account?venster=bevestigen&voor=tweestaps#made-cms-inloggen');

    expect($editor->fresh()?->two_factor_secret)->toBeNull();
});

it('goes back to the card Inloggen when two factor is on already or there is no password', function (string $state): void {
    $editor = Editor::factory()->create();
    $secret = startTwoFactor($editor);
    $state === 'on'
        ? $editor->forceFill(['two_factor_secret' => 'KRUGS4ZANFZSAYJAONSWG4TFOQQGC3TE', 'two_factor_confirmed_at' => CarbonImmutable::now()])->save()
        : $editor->forceFill(['password' => null])->save();

    $this->actingAs($editor->fresh() ?? $editor, 'made-cms')
        ->post('made-cms/account/two-factor', ['code' => (new Google2FA)->getCurrentOtp($secret)])
        ->assertRedirect('/made-cms/account#made-cms-inloggen');

    expect($editor->fresh()?->two_factor_secret)->not->toBe($secret);

    Notification::assertNothingSent();
})->with(['on already' => ['on'], 'without a password' => ['no password']]);

it('stops after too many codes, with the wait under the field', function (): void {
    $editor = Editor::factory()->create();
    startTwoFactor($editor);

    foreach (range(1, 5) as $attempt) {
        $this->post('made-cms/account/two-factor', ['code' => '000000']);
    }

    $this->post('made-cms/account/two-factor', ['code' => '000000'])
        ->assertRedirect('/made-cms/account?venster=tweestaps#made-cms-inloggen')
        ->assertSessionHasErrors('code');

    expect(session('errors')?->first('code'))->toStartWith('Even rustig aan.');
});

it('lets no guest turn two factor on', function (): void {
    $this->post('made-cms/account/two-factor', ['code' => '123456'])->assertRedirect();

    Notification::assertNothingSent();
});
