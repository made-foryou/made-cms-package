<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Page;

const TARIEF_SENIOREN = '2a5c7e9b-3d4f-4a6b-8c1d-0e2f4a6b8c1d';
const TARIEF_JEUGD = '3b6d8f0a-4e5a-4b7c-9d2e-1f3a5b7c9d2e';

beforeEach(function (): void {
    useWorkbenchSite();

    // The fee of the youth is a text a former text field stored.
    $this->page = Page::factory()->published()->at('/')->withStrips([
        storedStrip('hero', ['kop' => 'Lid worden'], id: 'hero'),
        storedStrip('contributie', [
            'kop' => 'Contributie',
            'leden' => 142,
            'inschrijfgeld' => ['cents' => 1500, 'currency' => 'EUR'],
            'tarieven' => [
                ['id' => TARIEF_SENIOREN, 'groep' => 'Senioren', 'bedrag' => ['cents' => 18750, 'currency' => 'EUR']],
                ['id' => TARIEF_JEUGD, 'groep' => 'Jeugd', 'bedrag' => '95,50'],
            ],
        ], id: 'fees'),
    ])->create(['title' => 'Lid worden']);

    $this->actingAs(Editor::factory()->create(), 'made-cms');
});

it('saves a number as a number and an amount in cents, with their units beside the input', function (): void {
    $shell = openStrip($this->page, 'fees', "document.querySelector('[data-path=\"leden\"] input')?.value === '142'");

    $shell->assertSeeIn('[data-path="leden"] [data-slot="suffix"]', 'leden')
        ->assertSeeIn('[data-path="inschrijfgeld"] [data-slot="prefix"]', '€')
        ->assertValue('[data-path="inschrijfgeld"] input', '15')
        ->type('[data-path="leden"] input', '150')
        ->type('[data-path="inschrijfgeld"] input', '20');

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftOf($this->page, 'fees')['values']['leden'] ?? null)->toBe(150)
        ->and(draftOf($this->page, 'fees')['values']['inschrijfgeld'] ?? null)->toBeStoredAs(['cents' => 2000, 'currency' => 'EUR'])
        ->and($shell->script("() => document.querySelector('[data-path=\"leden\"] input').getAttribute('aria-describedby').split(' ').map((id) => document.getElementById(id).textContent.trim())"))
        ->toBe(['leden', 'Hoeveel leden de club nu heeft.', '']);

    $shell->assertNoJavaScriptErrors();
});

it('refuses text in a number and cents in an amount without cents, with a message at the field', function (): void {
    $shell = openStrip($this->page, 'fees', "document.querySelector('[data-path=\"leden\"] input')?.value === '142'");

    $shell->type('[data-path="leden"] input', 'veel')
        ->type('[data-path="inschrijfgeld"] input', '15,50')
        ->click('[data-path="kop"] input');

    expect($shell->script(waitUntil("document.querySelector('[data-path=\"leden\"] > [data-slot=\"error\"]')?.textContent === 'Vul bij Leden een heel getal in.'")))->toBeTrue();

    $shell->assertSeeIn('[data-path="inschrijfgeld"] > [data-slot="error"]', 'Vul bij Inschrijfgeld een bedrag zonder centen in.')
        ->assertAttribute('[data-path="leden"] input', 'aria-invalid', 'true');

    expect(Page::query()->findOrFail($this->page->id)->draft_strips)->toBeNull();

    $shell->assertNoJavaScriptErrors();
});

it('shows an amount a former text field stored as an amount, also in the title of its item', function (): void {
    $shell = openStrip($this->page, 'fees', "document.querySelectorAll('[data-path=\"tarieven\"] li').length === 2");

    $shell->assertSeeIn('[data-path="tarieven"] li:nth-child(1)', '€ 187,50 per jaar')
        ->assertSeeIn('[data-path="tarieven"] li:nth-child(2)', '€ 95,50 per jaar')
        ->click('[data-path="tarieven"] li:nth-child(2) [data-slot="edit"]')
        ->assertValue('[data-path="tarieven.1.bedrag"] input', '95,50')
        ->assertSeeIn('[data-path="tarieven.1.bedrag"] [data-slot="suffix"]', 'per jaar')
        ->type('[data-path="tarieven.1.bedrag"] input', '99')
        ->click('[data-slot="done"]');

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftOf($this->page, 'fees')['values']['tarieven'][1]['bedrag'] ?? null)->toBeStoredAs(['cents' => 9900, 'currency' => 'EUR']);

    $shell->assertNoJavaScriptErrors();
});

it('patches a number in the site while the editor types, and reloads the frame for an amount', function (): void {
    $shell = openStrip($this->page, 'fees', "document.querySelector('[data-path=\"leden\"] input')?.value === '142'");
    $members = siteInFrame()."?.querySelector('[data-cms-strip=\"fees\"] [data-cms-field=\"leden\"]')?.textContent";

    $shell->script(markFrame());
    $shell->type('[data-path="leden"] input', '1500');

    expect($shell->script(waitUntil("{$members} === '1500'")))->toBeTrue()
        ->and($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and($shell->script('() => '.frameReloaded()))->toBeFalse();

    $shell->type('[data-path="inschrijfgeld"] input', '25');

    expect($shell->script(waitUntil(frameReloaded().' && '.siteInFrame()."?.querySelector('[data-cms-strip=\"fees\"]')?.textContent.includes('€ 25')")))->toBeTrue();

    $shell->assertNoJavaScriptErrors();
});
