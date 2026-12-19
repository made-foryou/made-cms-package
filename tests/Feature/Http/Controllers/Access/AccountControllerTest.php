<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Access\Actions\StartPasskeyRegistration;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Enums\Theme;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\EmailChange;
use Made\CmsPackage\Access\Models\Passkey;
use Made\CmsPackage\Database\Factories\Access\EditorFactory;
use Made\CmsPackage\Database\Factories\Access\EmailChangeFactory;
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

it('offers to add a passkey while there is none', function (): void {
    config(['app.url' => 'https://example.org']);

    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('made-cms/account')
        ->assertSeeInOrder(['Passkeys', 'Uit', 'Inloggen met je vinger, je gezicht of de pincode van je apparaat, zonder code of wachtwoord.', 'Toevoegen'])
        ->assertSee('href="/made-cms/account?venster=passkey#made-cms-inloggen"', false)
        ->assertDontSee('Je passkeys');
});

it('lists the passkeys, newest first, with when they were added and last used', function (): void {
    config(['app.url' => 'https://example.org']);
    $this->travelTo('2026-12-19 10:00:00');
    $editor = Editor::factory()->create();
    $older = Passkey::factory()->for($editor)->create(['name' => 'Telefoon', 'created_at' => '2026-09-03 09:00:00', 'last_used_at' => '2026-10-28 09:00:00']);
    $newer = Passkey::factory()->for($editor)->create(['name' => 'Safari op Mac', 'created_at' => '2026-10-12 09:00:00', 'last_used_at' => '2026-12-19 08:00:00']);
    Passkey::factory()->for($editor)->create(['name' => 'Laptop thuis', 'created_at' => '2026-08-01 09:00:00']);

    $this->actingAs($editor, 'made-cms')
        ->get('made-cms/account')
        ->assertSeeInOrder([
            'Passkeys', 'Aan', 'Je kunt inloggen met je apparaat. Een code per mail blijft werken; een code uit je app vragen we dan niet.', 'Nog een toevoegen',
            'Safari op Mac', 'Toegevoegd op 12 oktober · laatst gebruikt vandaag',
            'Telefoon', 'Toegevoegd op 3 september · laatst gebruikt op 28 oktober',
            'Laptop thuis', 'Toegevoegd op 1 augustus · nog niet gebruikt',
        ])
        ->assertSee('aria-label="Je passkeys"', false)
        ->assertSee('href="/made-cms/account?venster=passkey-naam&amp;passkey='.$newer->id.'#made-cms-inloggen" aria-label="Naam wijzigen van Safari op Mac"', false)
        ->assertSee('href="/made-cms/account?venster=passkey-verwijderen&amp;passkey='.$older->id.'#made-cms-inloggen" aria-label="Telefoon verwijderen"', false)
        ->assertDontSee('<span class="pil aan">Nieuw</span>', false);
});

it('offers no more passkeys than one may have', function (): void {
    config(['app.url' => 'https://example.org']);
    $editor = Editor::factory()->create();
    Passkey::factory()->for($editor)->count(StartPasskeyRegistration::MAX_PASSKEYS)->create();

    $this->actingAs($editor, 'made-cms')
        ->get('made-cms/account')
        ->assertSee('Je hebt 10 passkeys, het hoogste aantal. Verwijder er een om een nieuwe toe te voegen.')
        ->assertDontSee('Nog een toevoegen');

    $this->withSession(confirmedSession())->get('made-cms/account?venster=passkey')->assertDontSee('id="made-cms-account-dialoog"', false);
});

it('says passkeys do not work at an address of the site no browser makes one for', function (): void {
    config(['app.url' => 'http://192.0.2.10']);

    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('made-cms/account')
        ->assertSee('Passkeys werken niet op dit adres van de site. Een code per mail blijft gewoon werken.')
        ->assertDontSee('venster=passkey', false);

    $this->withSession(confirmedSession())->get('made-cms/account?venster=passkey')->assertDontSee('id="made-cms-account-dialoog"', false);
});

it('opens adding a passkey once confirmed: what it is, and every step the script shows', function (): void {
    config(['app.url' => 'https://www.example.org']);

    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->withSession(confirmedSession())
        ->get('made-cms/account?venster=passkey')
        ->assertSeeInOrder([
            'Passkey toevoegen · stap 1 van 2', 'Inloggen met je apparaat',
            'Hij werkt alleen op example.org. Een nagemaakte inlogpagina kan er niets mee.',
            'Passkey toevoegen', 'Annuleren', 'Hierna vraagt je apparaat om je vinger, je gezicht of je pincode.',
        ])
        ->assertSee('data-passkey="{&quot;options&quot;:&quot;\/made-cms\/account\/passkeys\/options&quot;,&quot;add&quot;:&quot;\/made-cms\/account\/passkeys&quot;}"', false)
        ->assertSee('<template data-passkey-template="waiting">', false)
        ->assertSee('Wachten op je apparaat.')
        ->assertSee('Het venster van je apparaat is gesloten, of het duurde te lang. Aan je account is niets veranderd.')
        ->assertSee('Hier staat al een passkey')
        ->assertSee('Deze browser kan geen passkey maken')
        ->assertSee('Je hebt 10 passkeys, het hoogste aantal. Verwijder er eerst een die je niet meer gebruikt.');
});

it('asks first to confirm before adding a passkey when the login is older than 15 minutes', function (): void {
    config(['app.url' => 'https://example.org']);

    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('made-cms/account?venster=passkey')
        ->assertSee('<input type="hidden" name="voor" value="passkey">', false)
        ->assertSee('Je login is ouder dan 15 minuten en je wilt een passkey toevoegen.')
        ->assertDontSee('Inloggen met je apparaat');
});

it('opens renaming a passkey without asking to confirm', function (): void {
    $editor = Editor::factory()->create();
    $passkey = Passkey::factory()->for($editor)->create(['name' => 'Telefoon']);

    $this->actingAs($editor, 'made-cms')
        ->get('made-cms/account?venster=passkey-naam&passkey='.$passkey->id)
        ->assertSeeInOrder(['Passkey', 'Naam wijzigen', 'De naam helpt je de passkey te herkennen. Aan het inloggen verandert niets.', 'Naam van deze passkey', 'Naam opslaan', 'Annuleren'])
        ->assertSee('value="Telefoon"', false)
        ->assertSee('action="/made-cms/account/passkeys/'.$passkey->id.'"', false)
        ->assertDontSee('De passkey is gemaakt en hoort nu bij je account.');
});

it('opens removing a passkey once confirmed, saying what keeps working', function (int $count, string $keeps): void {
    $editor = Editor::factory()->create();
    $passkey = Passkey::factory()->for($editor)->create(['name' => 'Telefoon']);
    Passkey::factory()->for($editor)->count($count - 1)->create();

    $this->actingAs($editor, 'made-cms')
        ->withSession(confirmedSession())
        ->get('made-cms/account?venster=passkey-verwijderen&passkey='.$passkey->id)
        ->assertSeeInOrder(['Inloggen', '‘Telefoon’ verwijderen?', 'Met deze passkey kun je daarna niet meer inloggen. '.$keeps, 'Ja, passkey verwijderen', 'Nee, laten staan'])
        ->assertSee('action="/made-cms/account/passkeys/'.$passkey->id.'"', false);
})->with([
    'the only one' => [1, 'Een code per mail blijft werken.'],
    'one of two' => [2, 'Je andere passkey en een code per mail blijven werken.'],
    'one of three' => [3, 'Je andere passkeys en een code per mail blijven werken.'],
]);

it('keeps which passkey to remove while asking to confirm', function (): void {
    $editor = Editor::factory()->create();
    $passkey = Passkey::factory()->for($editor)->create();

    $this->actingAs($editor, 'made-cms')
        ->get('made-cms/account?venster=bevestigen&voor=passkey-verwijderen&passkey='.$passkey->id)
        ->assertSee('Je login is ouder dan 15 minuten en je wilt een passkey verwijderen.')
        ->assertSee('<input type="hidden" name="passkey" value="'.$passkey->id.'">', false);

    $this->post('made-cms/account/confirm/password', ['voor' => 'passkey-verwijderen', 'passkey' => (string) $passkey->id, 'password' => EditorFactory::PASSWORD])
        ->assertRedirect('/made-cms/account?venster=passkey-verwijderen&passkey='.$passkey->id.'#made-cms-inloggen');
});

it('opens no window for a passkey of another editor', function (string $window): void {
    $passkey = Passkey::factory()->create();

    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->withSession(confirmedSession())
        ->get('made-cms/account?venster='.$window.'&passkey='.$passkey->id)
        ->assertOk()
        ->assertDontSee('id="made-cms-account-dialoog"', false);
})->with(['renaming' => ['passkey-naam'], 'removing' => ['passkey-verwijderen'], 'confirming to remove' => ['bevestigen&voor=passkey-verwijderen']]);

it('offers to turn two factor on, also without a password, and to manage it once it is on', function (string $state, string $button): void {
    $factory = match ($state) {
        'on' => Editor::factory()->withTwoFactor(),
        'without a password' => Editor::factory()->withoutPassword(),
        default => Editor::factory(),
    };

    $this->actingAs($factory->create(), 'made-cms')
        ->get('made-cms/account')
        ->assertSee('<a class="knop stil inlogrij-knop" href="/made-cms/account?venster=tweestaps#made-cms-inloggen">'.$button.'</a>', false);
})->with([
    'off' => ['off', 'Aanzetten'],
    'without a password' => ['without a password', 'Aanzetten'],
    'on' => ['on', 'Beheren'],
]);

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

it('says when changing the address, the password, two factor or passkeys asks first if it is you', function (): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('made-cms/account')
        ->assertSee('Je e-mailadres, wachtwoord, tweestapsverificatie en passkeys wijzigen vraagt eerst of jij het bent, als je login ouder is dan 15 minuten.');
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

it('opens turning two factor on right away within 15 minutes: the code to scan, the key and the field of the code', function (): void {
    $editor = Editor::factory()->create(['email' => 'redacteur@example.org']);

    $response = $this->actingAs($editor, 'made-cms')
        ->withSession(confirmedSession(minutesAgo: 5))
        ->get('made-cms/account?venster=tweestaps')
        ->assertOk()
        ->assertSee('id="made-cms-account-dialoog"', false)
        ->assertSeeInOrder([
            'Tweestapsverificatie · stap 1 van 2',
            'Scan de code met je app',
            'Vanaf nu vragen we bij inloggen met je wachtwoord ook een code uit je app. Log je in met een code per mail, dan niet.',
            'Open een app als Google Authenticator, Microsoft Authenticator of 1Password en scan de code. Lukt scannen niet, typ dan deze sleutel over:',
            'Code uit je app',
            'Zo weten we dat de app goed staat.',
            'Code klopt, verder',
            'Annuleren',
        ])
        ->assertSee('<svg', false)
        ->assertSee('action="/made-cms/account/two-factor"', false)
        ->assertSee('autocomplete="one-time-code"', false)
        ->assertSee('inputmode="numeric"', false);

    $secret = shownTwoFactorKey($response);

    expect($secret)->toMatch('/^[A-Z2-7]{32}$/')
        ->and($editor->fresh()?->two_factor_secret)->toBeNull()
        ->and($response->getContent())->toContain(implode(' ', str_split($secret, 4)));
});

it('keeps showing the same key in this browser until two factor is on', function (): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms')->withSession(confirmedSession());

    $first = shownTwoFactorKey($this->get('made-cms/account?venster=tweestaps'));

    expect(shownTwoFactorKey($this->get('made-cms/account?venster=tweestaps')))->toBe($first);
});

it('never shows the key one editor started with to another editor in the same browser', function (): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms')->withSession(confirmedSession());
    $first = shownTwoFactorKey($this->get('made-cms/account?venster=tweestaps'));

    $this->actingAs(Editor::factory()->create(), 'made-cms');

    expect(shownTwoFactorKey($this->get('made-cms/account?venster=tweestaps')))->not->toBe($first);
});

it('asks first to confirm before two factor when the login is older than 15 minutes, saying what for', function (string $state, string $why): void {
    $editor = ($state === 'on' ? Editor::factory()->withTwoFactor() : Editor::factory())->create();

    $this->actingAs($editor, 'made-cms')
        ->withSession(confirmedSession(minutesAgo: 16))
        ->get('made-cms/account?venster=tweestaps')
        ->assertOk()
        ->assertSee('Bevestig dat jij het bent')
        ->assertSee($why)
        ->assertSee('name="voor" value="tweestaps"', false)
        ->assertDontSee('Scan de code met je app')
        ->assertDontSee('Staat aan sinds');
})->with([
    'off' => ['off', 'Je login is ouder dan 15 minuten en je wilt tweestapsverificatie aanzetten.'],
    'on' => ['on', 'Je login is ouder dan 15 minuten en je wilt tweestapsverificatie beheren.'],
]);

it('says first a password is needed, without asking to confirm, to an editor without one', function (): void {
    $this->actingAs(Editor::factory()->withoutPassword()->create(), 'made-cms')
        ->get('made-cms/account?venster=tweestaps')
        ->assertOk()
        ->assertSeeInOrder([
            'Eerst een wachtwoord',
            'Tweestapsverificatie hoort bij inloggen met een wachtwoord: wachtwoord plus een code uit je app. Jij logt in met een code per mail, en daar zit die tweede stap al in: alleen wie bij je mail kan, komt binnen.',
            'Wil je het toch? Stel dan eerst een wachtwoord in. Daarna kun je hier tweestapsverificatie aanzetten.',
            'Wachtwoord instellen',
            'Laat maar',
        ])
        ->assertSee('href="/made-cms/account?venster=wachtwoord#made-cms-inloggen"', false)
        ->assertDontSee('Bevestig dat jij het bent')
        ->assertDontSee('class="qr"', false);
});

it('opens managing two factor once it is on: since when, the recovery codes left, new codes and turning it off', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-12 09:30:00'));
    $editor = Editor::factory()->withTwoFactor()->create();
    $this->travelTo(CarbonImmutable::parse('2027-01-05 10:00:00'));

    $this->actingAs($editor, 'made-cms')
        ->withSession(confirmedSession())
        ->get('made-cms/account?venster=tweestaps')
        ->assertOk()
        ->assertSeeInOrder([
            'Staat aan sinds 12 maart 2026',
            'Log je in met je wachtwoord, dan vragen we ook een code uit je app. Log je in met een code per mail, dan niet; die mail is dan de tweede stap.',
            'Herstelcodes',
            '2 van 8 over. Elke code werkt één keer.',
            'Nieuwe herstelcodes',
            'Nieuwe codes maken de oude ongeldig. Je krijgt er een mail over.',
            'App niet meer? Zet tweestapsverificatie hieronder uit; bevestigen kan ook met een code per mail.',
            'Tweestapsverificatie uitzetten',
            'Sluiten',
        ])
        ->assertSee('action="/made-cms/account/two-factor/recovery-codes"', false)
        ->assertSee('action="/made-cms/account/two-factor"', false)
        ->assertSee('name="_method" value="DELETE"', false)
        ->assertDontSee('Scan de code met je app');
});

it('says the recovery codes show only once when the window of the codes opens without new ones', function (): void {
    $this->actingAs(Editor::factory()->withTwoFactor()->create(), 'made-cms')
        ->get('made-cms/account?venster=herstelcodes')
        ->assertOk()
        ->assertSee('Herstelcodes zie je maar één keer, direct nadat ze gemaakt zijn. Kwijt? Maak nieuwe bij Beheren; de oude werken dan niet meer.')
        ->assertSee('href="/made-cms/account?venster=tweestaps#made-cms-inloggen"', false)
        ->assertDontSee('herstel-code-een');
});

it('opens no window of recovery codes while two factor is off', function (): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->withSession(confirmedSession())
        ->get('made-cms/account?venster=herstelcodes')
        ->assertOk()
        ->assertDontSee('id="made-cms-account-dialoog"', false);
});

it('offers to change the address, in a card of its own', function (): void {
    $this->actingAs(Editor::factory()->create(['email' => 'sam@example.org']), 'made-cms')
        ->get('made-cms/account')
        ->assertSee('<section class="kaart" id="made-cms-e-mailadres" aria-labelledby="made-cms-email-kop">', false)
        ->assertSee('<a class="knop stil accountadres-knop" href="/made-cms/account?venster=e-mailadres#made-cms-e-mailadres">Wijzigen</a>', false)
        ->assertSeeInOrder([
            'E-mailadres',
            'sam@example.org',
            'Wijzigen',
            'Het nieuwe adres krijgt eerst een code; pas daarna wisselt het. Het oude adres krijgt een berichtje.',
        ]);
});

it('says the address can change again once the old one can no longer undo the last change', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-11-06 14:02', config()->string('app.timezone')));
    $editor = Editor::factory()->create(['email' => 'nieuw@example.org']);
    EmailChange::factory()->confirmed()->create(['editor_id' => $editor->id, 'undo_expires_at' => now()->addDays(2)]);

    $this->actingAs($editor, 'made-cms')
        ->get('made-cms/account')
        ->assertSee('<button type="button" class="knop stil accountadres-knop" disabled>Wijzigen</button>', false)
        ->assertDontSee('venster=e-mailadres', false)
        ->assertDontSee('Het nieuwe adres krijgt eerst een code')
        ->assertSeeInOrder([
            'nieuw@example.org',
            'Je hebt je adres net gewijzigd.',
            'Opnieuw wijzigen kan vanaf 8 november, 14:02. Zo houdt je oude adres 24 uur de tijd om "Dit was ik niet" te gebruiken.',
        ]);
});

it('offers to change the address again once the link of the last change expired or was used', function (string $state): void {
    $editor = Editor::factory()->create();
    EmailChange::factory()->confirmed()->{$state}()->create(['editor_id' => $editor->id]);

    $this->actingAs($editor, 'made-cms')
        ->get('made-cms/account')
        ->assertSee('href="/made-cms/account?venster=e-mailadres#made-cms-e-mailadres"', false)
        ->assertDontSee('Je hebt je adres net gewijzigd.');
})->with(['expired' => ['linkExpired'], 'undone' => ['undone']]);

it('opens the window of a new address right away within 15 minutes, in the card of the address', function (): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->withSession(confirmedSession(minutesAgo: 14))
        ->get('made-cms/account?venster=e-mailadres')
        ->assertSee('<dialog class="weghaaldialoog accountdialoog" id="made-cms-account-dialoog" aria-labelledby="made-cms-account-dialoog-kop" data-dialog data-close="/made-cms/account#made-cms-e-mailadres" open>', false)
        ->assertSee('<form method="post" action="/made-cms/account/email"', false)
        ->assertSee('type="email" name="email"', false)
        ->assertSee('autocomplete="email"', false)
        ->assertSeeInOrder(['id="made-cms-e-mailadres"', 'id="made-cms-account-dialoog"', 'id="made-cms-inloggen"'], false)
        ->assertSeeInOrder([
            'E-mailadres · stap 1 van 2',
            'Welk adres wordt het?',
            'We sturen een code naar het nieuwe adres. Pas als je die invult, wisselt het adres; tot die tijd verandert er niets.',
            'Nieuw e-mailadres',
            'Je logt straks in met dit adres; je inlogcodes komen hier.',
            'Stuur de code</button>',
            'Annuleren',
        ], false);
});

it('asks first to confirm before changing the address when the login is older than 15 minutes', function (): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('made-cms/account?venster=e-mailadres')
        ->assertSee('data-close="/made-cms/account#made-cms-e-mailadres"', false)
        ->assertSee('<input type="hidden" name="voor" value="e-mailadres">', false)
        ->assertSeeInOrder(['id="made-cms-e-mailadres"', 'Bevestig dat jij het bent', 'id="made-cms-inloggen"'], false)
        ->assertSee('Je login is ouder dan 15 minuten en je wilt je e-mailadres wijzigen. Dat doen we niet zomaar: typ je wachtwoord.')
        ->assertDontSee('Welk adres wordt het?');
});

it('leaves out the window of a new address while the old one can still undo the last change', function (string $query): void {
    $editor = Editor::factory()->create();
    EmailChange::factory()->confirmed()->create(['editor_id' => $editor->id]);

    $this->actingAs($editor, 'made-cms')
        ->withSession(confirmedSession())
        ->get('made-cms/account?'.$query)
        ->assertOk()
        ->assertDontSee('id="made-cms-account-dialoog"', false);
})->with([
    'the window' => ['venster=e-mailadres'],
    'confirming for it' => ['venster=bevestigen&voor=e-mailadres'],
    'the window of the code' => ['venster=e-mailadres-code'],
]);

it('opens the window of the code while this browser waits for one, without asking again whether it is you', function (): void {
    $editor = Editor::factory()->create();
    EmailChange::factory()->create(['editor_id' => $editor->id, 'email' => 'nieuw@example.org']);

    $this->actingAs($editor, 'made-cms')
        ->withSession(['made-cms-package.editor.binding' => EmailChangeFactory::BINDING])
        ->get('made-cms/account?venster=e-mailadres-code')
        ->assertSee('data-close="/made-cms/account#made-cms-e-mailadres"', false)
        ->assertSee('<form method="post" action="/made-cms/account/email/verify"', false)
        ->assertSee('autocomplete="one-time-code"', false)
        ->assertSee('inputmode="numeric"', false)
        ->assertSeeInOrder([
            'E-mailadres · stap 2 van 2',
            'Kijk in je nieuwe mailbox',
            'Zo weten we zeker dat het nieuwe adres van jou is en werkt.',
            'Code gestuurd naar',
            'nieuw@example.org',
            'Werkt 10 minuten. Tot je hem invult, blijft je oude adres gewoon werken.',
            'Code uit de mail op het nieuwe adres',
            'Adres wijzigen</button>',
            '<a class="tekstlink" href="/made-cms/account?venster=e-mailadres#made-cms-e-mailadres">Stuur een nieuwe code</a>',
            'Annuleren',
        ], false)
        ->assertDontSee('Bevestig dat jij het bent');
});

it('fills in the address this browser waits for when a new code is asked for', function (): void {
    $editor = Editor::factory()->create();
    EmailChange::factory()->create(['editor_id' => $editor->id, 'email' => 'nieuw@example.org']);

    $this->actingAs($editor, 'made-cms')
        ->withSession([...confirmedSession(), 'made-cms-package.editor.binding' => EmailChangeFactory::BINDING])
        ->get('made-cms/account?venster=e-mailadres')
        ->assertSee('Welk adres wordt het?')
        ->assertSee('name="email" value="nieuw@example.org"', false);
});

it('offers a new address instead of the code to another browser or once the code expired', function (string $binding, string $state): void {
    $editor = Editor::factory()->create();
    $factory = EmailChange::factory();
    ($state === 'waiting' ? $factory : $factory->{$state}())->create(['editor_id' => $editor->id, 'email' => 'nieuw@example.org']);

    $this->actingAs($editor, 'made-cms')
        ->withSession([...confirmedSession(), 'made-cms-package.editor.binding' => $binding])
        ->get('made-cms/account?venster=e-mailadres-code')
        ->assertSee('Welk adres wordt het?')
        ->assertDontSee('nieuw@example.org')
        ->assertDontSee('Kijk in je nieuwe mailbox');
})->with([
    'another browser' => ['een-andere-browser', 'waiting'],
    'expired' => [EmailChangeFactory::BINDING, 'expired'],
    'used' => [EmailChangeFactory::BINDING, 'consumed'],
]);

it('shows no window of a changed address without a change right before', function (): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->withSession(confirmedSession())
        ->get('made-cms/account?venster=e-mailadres-klaar')
        ->assertOk()
        ->assertDontSee('id="made-cms-account-dialoog"', false);
});
