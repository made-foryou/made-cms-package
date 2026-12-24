<?php

declare(strict_types=1);

use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormField;
use Made\CmsPackage\Forms\Models\FormTally;

beforeEach(function (): void {
    // The mail of what comes in stays out of these tests.
    config(['mail.default' => 'array']);
    useWorkbenchSite();

    $form = Form::factory()->open()->withKey('contact')->mailingTo('info@example.org')->create(['confirms' => false]);
    FormField::factory()->for($form)->withKey('naam')->atPosition(0)->create(['label' => 'Naam', 'required' => true]);
    FormField::factory()->for($form)->withKey('onderwerp')->atPosition(1)->create(['label' => 'Onderwerp', 'kind' => FieldKind::Choice, 'settings' => ['options' => ['Een vraag', 'Een offerte'], 'other' => true]]);
    FormField::factory()->for($form)->withKey('bericht')->atPosition(2)->create(['label' => 'Bericht', 'kind' => FieldKind::LongText, 'settings' => ['max_length' => 500, 'counter' => true]]);

    $this->form = $form;
});

it('takes a form without a script, and puts the cursor in the first field that is wrong', function (): void {
    $page = visit('/werkbank/formulier', ['javaScriptEnabled' => false]);

    $page->assertSeeIn('#made-cms-field-contact--bericht_counter', 'Hoogstens 500 tekens.')
        ->type('#made-cms-field-contact--bericht', 'Is de zaal vrij?')
        ->click('main button[type="submit"]')
        ->assertSee('Vul dit veld in.')
        ->assertDontSeeIn('#made-cms-form-contact--voettekst', 'Vul dit veld in.')
        ->assertValue('#made-cms-field-contact--bericht', 'Is de zaal vrij?')
        ->assertValue('#made-cms-field-contact--voettekst--bericht', '');

    expect($page->script(waitUntil("document.activeElement.id === 'made-cms-field-contact--naam'")))->toBeTrue()
        // The label above the input it went back to is in view.
        ->and($page->script("() => document.querySelector('label[for=\"made-cms-field-contact--naam\"]').getBoundingClientRect().top >= 0"))->toBeTrue();

    $page->type('#made-cms-field-contact--naam', 'Robin')
        ->click('main button[type="submit"]')
        ->assertSee('Bedankt! Je formulier is verstuurd.')
        ->assertNotPresent('form[id="made-cms-form-contact"]')
        ->assertPresent('form[id="made-cms-form-contact--voettekst"]');

    expect(FormTally::query()->sole()->count)->toBe(1);
});

it('puts the cursor at something else when that is what misses', function (): void {
    $page = visit('/werkbank/formulier');

    $page->type('#made-cms-field-contact--naam', 'Robin')
        ->click('label[for="made-cms-field-contact--onderwerp_3"]')
        ->click('main button[type="submit"]')
        ->assertSee('Vul in wat je bedoelt bij Anders.');

    expect($page->script(waitUntil("document.activeElement.id === 'made-cms-field-contact--onderwerp_other'")))->toBeTrue()
        ->and($page->script("() => document.getElementById('made-cms-field-contact--onderwerp_3').checked"))->toBeTrue();

    $page->assertNoJavaScriptErrors();
});

it('chooses something else for a visitor who only wrote it down', function (): void {
    $page = visit('/werkbank/formulier', ['javaScriptEnabled' => false]);

    $page->type('#made-cms-field-contact--onderwerp_other', 'De zaal')
        ->click('main button[type="submit"]')
        ->assertSee('Vul dit veld in.')
        ->assertDontSee('Kies een van de mogelijkheden.')
        ->assertValue('#made-cms-field-contact--onderwerp_other', 'De zaal')
        ->assertRadioSelected('#made-cms-field-contact--onderwerp_3', '_other');
});

it('counts along while the visitor types, also what they typed before', function (): void {
    $page = visit('/werkbank/formulier');

    $page->assertSeeIn('#made-cms-field-contact--bericht_counter', '0 van 500 tekens')
        ->type('#made-cms-field-contact--bericht', 'Hallo 👋')
        ->assertSeeIn('#made-cms-field-contact--bericht_counter', '7 van 500 tekens')
        ->assertSeeIn('#made-cms-field-contact--voettekst--bericht_counter', '0 van 500 tekens')
        ->click('main button[type="submit"]')
        ->assertSee('Vul dit veld in.')
        ->assertSeeIn('#made-cms-field-contact--bericht_counter', '7 van 500 tekens')
        ->assertNoJavaScriptErrors();
});

it('gives what was typed back when the form closed meanwhile', function (): void {
    $page = visit('/werkbank/formulier');
    $page->type('#made-cms-field-contact--naam', 'Robin');

    $this->form->update(['state' => 'closed']);

    $page->click('main button[type="submit"]')
        ->assertSee('Dit formulier is net gesloten. Wat je invulde, is niet verstuurd:')
        ->assertSeeIn('#made-cms-form-contact', 'Robin')
        ->assertSeeIn('#made-cms-form-contact--voettekst', 'Dit formulier is gesloten.')
        ->assertNoJavaScriptErrors();
});
