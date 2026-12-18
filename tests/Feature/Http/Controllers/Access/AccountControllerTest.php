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

it('offers no button yet for the address or two factor', function (): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('made-cms/account')
        ->assertDontSee('Aanzetten</a>', false)
        ->assertDontSee('Beheren</a>', false);
});

it('offers to change a password that is set, with the day it was set', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-12 09:30:00'));
    $editor = Editor::factory()->create(['password_changed_at' => now()]);
    $this->travelTo(CarbonImmutable::parse('2027-01-05 10:00:00'));

    $this->actingAs($editor, 'made-cms')
        ->get('made-cms/account')
        ->assertSee('Ingesteld op 12 maart 2026. Nodig voor tweestapsverificatie; een code per mail werkt ook zonder.')
        ->assertSee('<a class="knop stil inlogrij-knop" href="/made-cms/account?venster=wachtwoord#made-cms-inloggen">Wijzigen</a>', false);
});

it('offers to set a password', function (): void {
    $this->actingAs(Editor::factory()->withoutPassword()->create(), 'made-cms')
        ->get('made-cms/account')
        ->assertSee('<a class="knop stil inlogrij-knop" href="/made-cms/account?venster=wachtwoord#made-cms-inloggen">Instellen</a>', false);
});

it('says when changing or removing the password asks first if it is you', function (): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('made-cms/account')
        ->assertSee('Je wachtwoord wijzigen of verwijderen vraagt eerst of jij het bent, als je login ouder is dan 15 minuten.');
});

it('opens the window of the password right away within 15 minutes of logging in or confirming', function (): void {
    config(['made-cms-package.passwords.uncompromised' => true]);

    $this->actingAs(Editor::factory()->create(['email' => 'redacteur@example.org']), 'made-cms')
        ->withSession(confirmedSession(minutesAgo: 14))
        ->get('made-cms/account?venster=wachtwoord')
        ->assertSee('<dialog class="weghaaldialoog accountdialoog" id="made-cms-account-dialoog" aria-labelledby="made-cms-account-dialoog-kop" data-dialog data-close="/made-cms/account#made-cms-inloggen" open>', false)
        ->assertSee('<form method="post" action="/made-cms/account/password"', false)
        ->assertSee('<input type="hidden" name="_method" value="PUT">', false)
        ->assertSeeInOrder([
            'Wachtwoord wijzigen',
            'Een wachtwoord is handig als je zonder je mail wilt inloggen, en het is nodig voor tweestapsverificatie. Een code per mail blijft altijd werken.',
            'Nieuw wachtwoord',
            'Minstens 12 tekens',
            'Niet je naam of e-mailadres',
            'Niet in een bekend datalek',
            'Verder geen regels: geen verplichte cijfers of tekens. Lang en uniek is wat telt.',
            'Andere apparaten worden uitgelogd; dit apparaat blijft ingelogd.',
            'Wachtwoord wijzigen</button>',
            'Annuleren',
        ], false)
        ->assertSee('type="password" name="password"', false)
        ->assertSee('autocomplete="new-password"', false)
        ->assertSee('minlength="12"', false)
        ->assertSee('value="redacteur@example.org" autocomplete="username"', false);
});

it('leaves out the data breach when the site does not check it', function (): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->withSession(confirmedSession())
        ->get('made-cms/account?venster=wachtwoord')
        ->assertSee('Minstens 12 tekens')
        ->assertDontSee('Niet in een bekend datalek');
});

it('calls it setting for an editor without a password', function (): void {
    $this->actingAs(Editor::factory()->withoutPassword()->create(), 'made-cms')
        ->withSession(confirmedSession())
        ->get('made-cms/account?venster=wachtwoord')
        ->assertSee('Wachtwoord instellen</h2>', false)
        ->assertSee('Wachtwoord instellen</button>', false);
});

it('asks first to confirm with the password when the login is older than 15 minutes', function (?int $minutesAgo): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->withSession($minutesAgo === null ? [] : confirmedSession($minutesAgo))
        ->get('made-cms/account?venster=wachtwoord')
        ->assertSee('<form method="post" action="/made-cms/account/confirm/password"', false)
        ->assertSee('<input type="hidden" name="voor" value="wachtwoord">', false)
        ->assertSeeInOrder([
            'Even checken',
            'Bevestig dat jij het bent',
            'Je login is ouder dan 15 minuten en je wilt je wachtwoord wijzigen. Dat doen we niet zomaar: typ je wachtwoord.',
            'Je wachtwoord',
            'Bevestigen</button>',
            'Liever een code per mail',
            'Annuleren',
            'Daarna hoef je dit 15 minuten niet opnieuw te doen.',
        ], false)
        ->assertSee('autocomplete="current-password"', false)
        ->assertDontSee('Nieuw wachtwoord')
        ->assertDontSee('Code uit je app');
})->with(['never confirmed' => [null], 'sixteen minutes ago' => [16]]);

it('asks for the code from the app as well when two factor is on', function (): void {
    $this->actingAs(Editor::factory()->withTwoFactor()->create(), 'made-cms')
        ->get('made-cms/account?venster=wachtwoord')
        ->assertSee('Dat doen we niet zomaar: typ je wachtwoord en de code uit je app.')
        ->assertSee('Code uit je app')
        ->assertSee('Omdat tweestapsverificatie aan staat. Geen app bij de hand? Een herstelcode werkt ook.')
        ->assertSee('autocomplete="one-time-code"', false);
});

it('confirms an editor without a password with a code by mail', function (): void {
    $this->actingAs(Editor::factory()->withoutPassword()->create(), 'made-cms')
        ->get('made-cms/account?venster=wachtwoord')
        ->assertSee('Je login is ouder dan 15 minuten en je wilt een wachtwoord instellen. Je hebt geen wachtwoord, dus we sturen een code naar je mail.')
        ->assertSee('<form method="post" action="/made-cms/account/confirm/code"', false)
        ->assertSee('Stuur de code</button>', false)
        ->assertDontSee('Je wachtwoord</label>', false);
});

it('shows the field for the code once it was sent', function (): void {
    $this->actingAs(Editor::factory()->create(['email' => 'redacteur@example.org']), 'made-cms')
        ->get('made-cms/account?venster=bevestigen&voor=wachtwoord&met=code')
        ->assertSee('<form method="post" action="/made-cms/account/confirm/code/verify"', false)
        ->assertSeeInOrder([
            'We hebben een code gestuurd naar redacteur@example.org. Werkt 10 minuten.',
            'Code uit je mail',
            'Bevestigen</button>',
            'Stuur een nieuwe code',
            'Annuleren',
        ], false)
        ->assertDontSee('Je wachtwoord</label>', false);
});

it('opens the window it was asked for once confirmed, also at the address of confirming', function (): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->withSession(confirmedSession())
        ->get('made-cms/account?venster=bevestigen&voor=wachtwoord&met=code')
        ->assertSee('Nieuw wachtwoord')
        ->assertDontSee('Bevestig dat jij het bent');
});

it('offers to remove a password that is set, at the end of its window', function (): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->withSession(confirmedSession())
        ->get('made-cms/account?venster=wachtwoord')
        ->assertSeeInOrder([
            'Wachtwoord wijzigen</button>',
            'Annuleren',
            '<a class="tekstlink alarm accountdialoog-weg" href="/made-cms/account?venster=wachtwoord-verwijderen#made-cms-inloggen">Wachtwoord verwijderen</a>',
        ], false);
});

it('offers no removal while there is no password', function (): void {
    $this->actingAs(Editor::factory()->withoutPassword()->create(), 'made-cms')
        ->withSession(confirmedSession())
        ->get('made-cms/account?venster=wachtwoord')
        ->assertDontSee('Wachtwoord verwijderen');
});

it('opens the window that removes the password, with what then happens', function (): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->withSession(confirmedSession())
        ->get('made-cms/account?venster=wachtwoord-verwijderen')
        ->assertSee('<dialog class="weghaaldialoog accountdialoog" id="made-cms-account-dialoog" aria-labelledby="made-cms-account-dialoog-kop" data-dialog data-close="/made-cms/account#made-cms-inloggen" open>', false)
        ->assertSee('<form method="post" action="/made-cms/account/password">', false)
        ->assertSee('<input type="hidden" name="_method" value="DELETE">', false)
        ->assertSeeInOrder([
            'Wachtwoord verwijderen?',
            'Je kunt prima zonder: een code per mail is dezelfde deur. Dit is wat er dan gebeurt.',
            'Je logt voortaan in met een code per mail.',
            'Andere apparaten waar je bent ingelogd, worden uitgelogd. Dit apparaat blijft ingelogd.',
            'Je krijgt een mail dat je wachtwoord is verwijderd. Een nieuw wachtwoord instellen kan altijd weer.',
            'Ja, wachtwoord verwijderen</button>',
            '<a class="tekstlink" href="/made-cms/account#made-cms-inloggen" autofocus>Nee, laten staan</a>',
        ], false)
        ->assertDontSee('Tweestapsverificatie gaat mee uit');
});

it('says two factor goes off with the password when it is on', function (): void {
    $this->actingAs(Editor::factory()->withTwoFactor()->create(), 'made-cms')
        ->withSession(confirmedSession())
        ->get('made-cms/account?venster=wachtwoord-verwijderen')
        ->assertSee('Je logt voortaan in met een code per mail. Tweestapsverificatie gaat mee uit; die hoort bij het wachtwoord.');
});

it('asks first to confirm before removing the password when the login is older than 15 minutes', function (): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('made-cms/account?venster=wachtwoord-verwijderen')
        ->assertSee('<input type="hidden" name="voor" value="wachtwoord-verwijderen">', false)
        ->assertSee('Je login is ouder dan 15 minuten en je wilt je wachtwoord verwijderen. Dat doen we niet zomaar: typ je wachtwoord.')
        ->assertDontSee('Ja, wachtwoord verwijderen');
});

it('leaves out the window that removes the password while there is none', function (string $query): void {
    $this->actingAs(Editor::factory()->withoutPassword()->create(), 'made-cms')
        ->withSession(confirmedSession())
        ->get('made-cms/account?'.$query)
        ->assertOk()
        ->assertDontSee('id="made-cms-account-dialoog"', false);
})->with(['the window' => ['venster=wachtwoord-verwijderen'], 'confirming for it' => ['venster=bevestigen&voor=wachtwoord-verwijderen']]);

it('opens no window it does not know', function (string $query): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->withSession(confirmedSession())
        ->get('made-cms/account?'.$query)
        ->assertOk()
        ->assertDontSee('id="made-cms-account-dialoog"', false);
})->with(['an unknown window' => ['venster=iets'], 'confirming for nothing, already confirmed' => ['venster=bevestigen'], 'a list' => ['venster[]=wachtwoord']]);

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
        ->assertSeeInOrder(['<div class="accountvoet">', '<form method="post" action="/made-cms/logout">', 'Uitloggen'], false);
});

it('stands in no group of the menu', function (): void {
    $this->actingAs(Editor::factory()->withRoles(Role::Admin)->create(), 'made-cms')
        ->get('made-cms/account')
        ->assertDontSee('aria-current="page"', false);
});
