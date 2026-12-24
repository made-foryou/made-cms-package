<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Site\VisitorForm;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost', 'app.name' => 'Voorbeeldclub', 'made-cms-package.forms.mail_to' => 'info@example.org']);
    $this->editor = Editor::factory()->withRoles(Role::Webmaster)->create();
});

function newFormScreen(array $session = []): string
{
    return (string) test()->actingAs(test()->editor, 'made-cms')
        ->withSession($session)
        ->get('made-cms/forms/new')
        ->assertOk()
        ->getContent();
}

/**
 * A step of the form as an editor reads it: its text on one line.
 */
function formStep(string $html, int $step): string
{
    $markup = str($html)->after('data-stap="'.$step.'"')->after('>')->before('</form>')->before('<fieldset class="stapvak"')->value();

    return trim((string) preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($markup))));
}

it('opens Nieuw formulier at its own address', function (): void {
    expect(route('made-cms-package.forms.create', [], false))->toBe('/made-cms/forms/new')
        ->and(route('made-cms-package.forms.store', [], false))->toBe('/made-cms/forms');
});

it('opens for the roles that open the screen Formulieren, and for no other', function (Role $role): void {
    $response = $this->actingAs(Editor::factory()->withRoles($role)->create(), 'made-cms')->get('made-cms/forms/new');

    if (in_array(Screen::Forms, $role->screens(), true)) {
        $response->assertOk()->assertSee('<h1 id="made-cms-titel">Wat voor formulier maak je?</h1>', false);
    } else {
        $response->assertForbidden();
    }
})->with(Role::cases());

it('sends a guest to the login page', function (): void {
    $this->get('made-cms/forms/new')->assertRedirect(route('made-cms-package.login'));
});

it('asks the kind of form, shows its fields and asks what happens with a submission, in three steps of one form', function (): void {
    expect(newFormScreen())
        ->toContain('<title>Nieuw formulier · Voorbeeldclub</title>')
        ->toContain('<a href="/made-cms/forms">Formulieren</a>')
        ->toContain('<span class="kruimel-hier">Nieuw formulier</span>')
        ->toContain('method="post" action="/made-cms/forms" data-wizard')
        ->toContain('data-tekst-1="Stap 1 van 3" data-tekst-2="Stap 2 van 3" data-tekst-3="Stap 3 van 3"')
        ->toMatch('/name="name" value="" autocomplete="off" placeholder="Bijvoorbeeld: Zaalhuur aanvragen" +required/')
        ->toContain('maxlength="100"')
        ->toContain('name="purpose" value=""')
        ->toContain('maxlength="255"')
        ->toContain('<a class="tekstlink" href="/made-cms/forms">Toch niet</a>')
        ->toContain('Wat vraag je in <span data-title-echo="name">dit formulier</span>?')
        ->toContain('<h2>Wat gebeurt er met een inzending?</h2>');
});

it('offers two starts, a question first, each with its explanation and its fields', function (): void {
    $html = newFormScreen();
    preg_match_all('/<input type="radio" name="start" value="([^"]*)"( checked)?>/', $html, $starts);

    expect($starts[1])->toBe(['question', 'application'])
        ->and($starts[2])->toBe([' checked', ''])
        ->and(formStep($html, 1))
        ->toContain('Een vraag of bericht Voor contact en losse vragen. Naam · E-mailadres · Bericht')
        ->toContain('Een aanmelding of aanvraag Om iets aan te vragen of mee te doen. Naam · E-mailadres · Telefoonnummer · Opmerking');
});

it('lists the fields of each start with their kind and whether a visitor has to fill them in', function (): void {
    expect(formStep(newFormScreen(), 2))
        ->toContain('3 velden Naam Korte tekst · verplicht E-mailadres E-mailadres · verplicht Bericht Lange tekst · verplicht')
        ->toContain('4 velden Naam Korte tekst · verplicht E-mailadres E-mailadres · verplicht Telefoonnummer Telefoonnummer · niet verplicht Opmerking Lange tekst · niet verplicht');
});

it('shows the labels in the language of the site, in a CMS that speaks another', function (): void {
    app()->setLocale('en');

    expect(formStep(newFormScreen(), 2))->toContain('Email address E-mailadres · verplicht');
});

it('labels the fields and quotes the thanks as visitors read them, on a site whose language falls back', function (): void {
    app()->setLocale('nl_NL');
    app()->setFallbackLocale('nl');
    $thanks = VisitorForm::thanksText(null);

    $html = newFormScreen();

    expect($thanks)->toBe('Bedankt! Je formulier is verstuurd.')
        ->and(formStep($html, 2))->toContain('Naam Korte tekst · verplicht')
        ->and(formStep($html, 3))->toContain("dan leest de bezoeker: “{$thanks}”");
});

it('says where the mail goes without an address, and how long the CMS holds one that does not arrive', function (): void {
    $html = newFormScreen();

    expect(formStep($html, 3))
        ->toContain('Laat je dit leeg, dan gaat het naar het standaardadres: info@example.org.')
        ->toContain('Komt een mail niet aan, dan houdt het CMS de inzending hoogstens 30 dagen vast.')
        ->and($html)->toMatch('/<input id="made-cms-mail_to" type="email" name="mail_to" value="" autocomplete="off" +aria-describedby/');
});

it('asks for an address when the site has no default one mail can go to', function (?string $default): void {
    config(['made-cms-package.forms.mail_to' => $default]);
    $html = newFormScreen();

    expect(formStep($html, 3))
        ->toContain('Je site heeft geen standaardadres, dus vul hier een adres in.')
        ->not->toContain('Laat je dit leeg, dan gaat het naar')
        ->and($html)->toMatch('/name="mail_to" value="" autocomplete="off" +required/');
})->with([null, 'info@']);

it('confirms unless the editor turns it off, and promises no copy of the answers', function (): void {
    $html = newFormScreen();

    expect($html)->toContain('id="made-cms-confirms" name="confirms" value="1" checked')
        ->and(formStep($html, 3))
        ->toContain('Naar het adres uit het veld E-mailadres. Wat de bezoeker invulde, staat er niet in.')
        ->toContain('Onderwerp We hebben je bericht ontvangen · dit formulier');
});

it('thanks with a text, saying what a visitor reads without one', function (): void {
    $html = newFormScreen();

    expect($html)->toContain('<input type="radio" name="after_sending" value="message" checked>')
        ->toContain('maxlength="1000"')
        ->and(formStep($html, 3))->toContain('Laat je dit leeg, dan leest de bezoeker: “Bedankt! Je formulier is verstuurd.”');
});

it('offers the pages of the site to go to, a draft marked as one, and none without an address or in the bin', function (): void {
    $thanks = Page::factory()->published()->at('/bedankt')->create(['title' => 'Heel *erg* bedankt']);
    $draft = Page::factory()->at('/dank-je-wel')->create(['title' => 'Dank je wel']);
    Page::factory()->create(['title' => 'Zonder adres']);
    Page::factory()->published()->at('/weg')->create(['title' => 'Weg'])->delete();

    preg_match_all('/<option value="([^"]*)"[^>]*>([^<]*)</', newFormScreen(), $options);

    expect($options[1])->toHaveCount(3)->toContain('', (string) $thanks->id, (string) $draft->id)
        ->and($options[1][0])->toBe('')
        ->and($options[2])->toContain('Kies een pagina', 'Heel erg bedankt · /bedankt', 'Dank je wel · /dank-je-wel (concept)');
});

it('promises nothing the CMS cannot do yet', function (): void {
    expect(newFormScreen())
        ->not->toContain('privacyverklaring')
        ->not->toContain('Bewaren')
        ->not->toContain('nieuwsbrief')
        ->not->toContain('Leeg beginnen')
        ->not->toContain('nog aanpassen')
        ->not->toContain('ook later');
});
