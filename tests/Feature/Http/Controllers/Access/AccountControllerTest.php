<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Enums\Theme;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Support\Site;

it('opens for every editor, whatever their roles', function (Role $role): void {
    $editor = Editor::factory()->withRoles($role)->create();

    $this->actingAs($editor, 'made-cms')
        ->get('made-cms/account')
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertSee('<h1 id="made-cms-titel">', false);
})->with(Role::cases());

it('sends a guest to the login page', function (): void {
    $this->get('made-cms/account')->assertRedirect(route('made-cms-package.login'));
});

it('is named for the account menu that links to it', function (): void {
    expect(route('made-cms-package.account', absolute: false))->toBe('/made-cms/account')
        ->and(route('made-cms-package.account.name', absolute: false))->toBe('/made-cms/account/name');
});

it('shows the name, the address and the roles of the editor, which the administrator arranges', function (): void {
    config()->set('app.name', 'TTV Voorbeeld');
    $editor = Editor::factory()->withRoles(Role::Webmaster, Role::Admin)->create(['name' => 'Sam de Vries', 'email' => 'sam@example.org']);

    $this->actingAs($editor, 'made-cms')
        ->get('made-cms/account')
        ->assertSeeInOrder([
            'Je account',
            'Sam de Vries',
            'Hoe je inlogt en hoe het CMS er voor jou uitziet. Je rollen op TTV Voorbeeld: Admin · Beheerder; die regelt de beheerder.',
            'Naam',
            'E-mailadres',
            'sam@example.org',
            'Inloggen',
            'Thema',
            'Uitloggen',
        ], false)
        ->assertSee('id="made-cms-name" type="text" name="name" value="Sam de Vries"', false);

    expect(Site::name())->toBe('TTV Voorbeeld');
});

it('names an editor without a name by the address', function (): void {
    $editor = Editor::factory()->create(['name' => '', 'email' => 'sam@example.org']);

    $this->actingAs($editor, 'made-cms')
        ->get('made-cms/account')
        ->assertSee('<h1 id="made-cms-titel">sam@example.org</h1>', false);
});

it('saves the name in a card of its own, with a plain form', function (): void {
    $editor = Editor::factory()->create();

    $this->actingAs($editor, 'made-cms')
        ->get('made-cms/account')
        ->assertSee('<section class="kaart" id="made-cms-naam" aria-labelledby="made-cms-naam-kop">', false)
        ->assertSee('<form class="formulier" method="post" action="/made-cms/account/name" data-unsaved>', false)
        ->assertSee('<input type="hidden" name="_method" value="PUT">', false);
});

it('tells how an editor with a password logs in', function (): void {
    $editor = Editor::factory()->create();

    $this->actingAs($editor, 'made-cms')
        ->get('made-cms/account')
        ->assertSee('Ingesteld. Nodig voor tweestapsverificatie; een code per mail werkt ook zonder.')
        ->assertSee('Uit. Met tweestapsverificatie vraagt het CMS bij inloggen met je wachtwoord ook een code uit je app.');
});

it('tells how an editor without a password logs in', function (): void {
    $editor = Editor::factory()->withoutPassword()->create();

    $this->actingAs($editor, 'made-cms')
        ->get('made-cms/account')
        ->assertSee('Niet ingesteld. Je logt in met een code per mail; dat is prima.')
        ->assertSee('Niet mogelijk zonder wachtwoord: een code per mail is al een tweede stap.');
});

it('tells since when two factor is on and how many recovery codes are left', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-12 09:30:00'));
    $editor = Editor::factory()->withTwoFactor()->create([
        'two_factor_recovery_codes' => array_map(fn (int $code): string => hash('sha256', (string) $code), range(1, 6)),
    ]);
    $this->travelTo(CarbonImmutable::parse('2027-01-05 10:00:00'));

    $this->actingAs($editor, 'made-cms')
        ->get('made-cms/account')
        ->assertSee('<span class="pil aan">Aan</span>', false)
        ->assertSee('Aan sinds 12 maart 2026 · 6 van 8 herstelcodes over. Alleen bij inloggen met je wachtwoord.');
});

it('says passkeys come soon', function (): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('made-cms/account')
        ->assertSeeInOrder(['Passkeys', 'Binnenkort', 'Inloggen met je vingerafdruk of gezicht, zonder code of wachtwoord. Zodra het kan, staat het hier.']);
});

it('offers no button yet for the address, the password or two factor', function (): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('made-cms/account')
        ->assertDontSee('Wijzigen</button>', false)
        ->assertDontSee('Instellen</button>', false)
        ->assertDontSee('Aanzetten</button>', false)
        ->assertDontSee('Beheren</button>', false);
});

it('shows the chosen theme pressed, with a plain form that stores it', function (): void {
    $editor = Editor::factory()->withTheme(Theme::Dark)->create();

    $this->actingAs($editor, 'made-cms')
        ->get('made-cms/account')
        ->assertSee('<form class="themakaart" method="post" action="/made-cms/account/theme" data-account-theme>', false)
        ->assertSee('<button type="submit" class="segment" name="theme" value="dark" aria-pressed="true"', false)
        ->assertSee('<button type="submit" class="segment" name="theme" value="light" aria-pressed="false"', false)
        ->assertSee('Systeem volgt je computer of telefoon. Je kunt het ook wisselen in het menu onder je naam.');
});

it('logs out at the bottom of the page', function (): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('made-cms/account')
        ->assertSee('<form class="accountvoet" method="post" action="/made-cms/logout">', false);
});

it('stands in no group of the menu', function (): void {
    $this->actingAs(Editor::factory()->withRoles(Role::Admin)->create(), 'made-cms')
        ->get('made-cms/account')
        ->assertDontSee('aria-current="page"', false);
});
