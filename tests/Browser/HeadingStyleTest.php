<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Strips\StripTypes;
use Made\CmsPackage\Tests\Fixtures\Strips\Poster;

beforeEach(function (): void {
    useWorkbenchSite();

    // The heading of the text strip has the styles H2 and H3; the heading of the hero has none.
    $this->page = Page::factory()->published()->at('/')->withStrips([
        storedStrip('hero', ['kop' => ['text' => 'Welkom bij de club', 'tag' => 'h1']], id: 'hero'),
        storedStrip('tekst', ['kop' => ['text' => 'Trainen', 'tag' => 'h2'], 'tekst' => '<p>Kom langs.</p>'], id: 'tekst'),
    ])->create(['title' => 'Home']);
});

/**
 * A JavaScript expression for the element the site prints for the heading of the text strip.
 */
function styledHeading(): string
{
    return siteInFrame()."?.querySelector('[data-cms-strip=\"tekst\"] [data-cms-field=\"kop\"]')";
}

/**
 * A script that lists the styles of the heading of the text strip in the side panel, the chosen one with a star.
 */
function stylesOfHeading(): string
{
    return <<<'JS'
        () => [...document.querySelectorAll('[data-path="kop.style"] [role="option"]')]
            .map((option) => option.querySelector('[data-slot="level-label"]').textContent + (option.getAttribute('aria-selected') === 'true' ? '*' : ''))
        JS;
}

it('lets a content manager choose the style of a heading next to its fixed level, after which the frame shows that look', function (): void {
    $this->actingAs(Editor::factory()->withRoles(Role::ContentManager)->create(), 'made-cms');
    $shell = openStrip($this->page, 'tekst', "document.querySelector('[data-path=\"kop\"] [data-slot=\"style\"]')?.textContent.trim() === 'Opmaak H2'");
    $heading = styledHeading();

    $shell->assertSeeIn('[data-path="kop"] [data-slot="level-fixed"]', 'H2')
        ->assertAttribute('[data-path="kop"] [data-slot="style"]', 'aria-label', 'Opmaak van de kop: H2. Wijzigen')
        ->assertSeeIn('[data-path="kop"] [data-slot="level-hint"]', 'Het niveau (H2) stelt de SEO-specialist in. De tekst en de opmaak kies je zelf.')
        ->assertMissing('[data-path="kop"] [data-slot="level"]')
        ->click('[data-path="kop"] [data-slot="style"]')
        ->assertVisible('[data-path="kop.style"] [role="listbox"]')
        ->assertAttribute('[data-path="kop"] [data-slot="style"]', 'aria-expanded', 'true')
        ->assertSeeIn('[data-path="kop.style"] [role="option"]:nth-child(2)', 'Zoals een H3 eruitziet op deze site.');

    expect($shell->script(stylesOfHeading()))->toBe(['H2*', 'H3'])
        ->and($shell->script("{$heading}?.getAttribute('data-heading-style')"))->toBe('h2');

    $shell->script(markFrame());
    $shell->click('[data-path="kop.style"] [role="option"]:nth-child(2)');

    expect($shell->script(waitUntil(frameReloaded()." && {$heading}?.localName === 'h2' && {$heading}.getAttribute('data-heading-style') === 'h3'")))->toBeTrue()
        ->and(draftOf($this->page, 'tekst')['values']['kop'] ?? null)->toBe(['text' => 'Trainen', 'tag' => 'h2', 'style' => 'h3']);

    $shell->assertSeeIn('[data-path="kop"] [data-slot="style"]', 'Opmaak H3')
        ->assertMissing('[data-path="kop.style"] [role="listbox"]');

    // Typing in the same style changes the text of the element on the site without reloading the frame.
    $shell->script(markFrame());
    $shell->type('[data-path="kop"] input', 'Trainingstijden');

    expect($shell->script(waitUntil("{$heading}?.textContent === 'Trainingstijden'")))->toBeTrue()
        ->and($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and($shell->script(valueAfter(frameReloaded(), 500)))->toBeFalse()
        ->and(draftOf($this->page, 'tekst')['values']['kop'] ?? null)->toBe(['text' => 'Trainingstijden', 'tag' => 'h2', 'style' => 'h3']);

    $shell->assertNoJavaScriptErrors();
});

it('lets an editor choose the style with the keyboard, and closes the styles with Escape', function (): void {
    $this->actingAs(Editor::factory()->withRoles(Role::ContentManager)->create(), 'made-cms');
    $shell = openStrip($this->page, 'tekst', "document.querySelector('[data-path=\"kop\"] [data-slot=\"style\"]')?.textContent.trim() === 'Opmaak H2'");
    $active = "document.getElementById(document.querySelector('[data-path=\"kop.style\"] [role=\"listbox\"]').getAttribute('aria-activedescendant'))?.querySelector('[data-slot=\"level-label\"]').textContent";

    $shell->keys('[data-path="kop"] [data-slot="style"]', 'Enter');

    expect($shell->script(waitUntil("{$active} === 'H2' && document.activeElement?.getAttribute('role') === 'listbox'")))->toBeTrue();

    $shell->keys('[data-path="kop.style"] [role="listbox"]', 'ArrowDown')
        ->keys('[data-path="kop.style"] [role="listbox"]', 'Enter');

    expect($shell->script(waitUntil(styledHeading()."?.getAttribute('data-heading-style') === 'h3' && document.activeElement?.dataset.slot === 'style'")))->toBeTrue()
        ->and(draftOf($this->page, 'tekst')['values']['kop']['style'] ?? null)->toBe('h3');

    $shell->keys('[data-path="kop"] [data-slot="style"]', 'Enter')
        ->keys('[data-path="kop.style"] [role="listbox"]', 'Home')
        ->keys('[data-path="kop.style"] [role="listbox"]', 'Escape');

    expect($shell->script(waitUntil("document.activeElement?.dataset.slot === 'style'")))->toBeTrue();

    $shell->assertMissing('[data-path="kop.style"] [role="listbox"]')
        ->assertSeeIn('[data-path="kop"] [data-slot="style"]', 'Opmaak H3')
        ->assertNoJavaScriptErrors();
});

it('lets the SEO specialist choose both the level and the style, one list open at a time', function (): void {
    $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms');
    $shell = openStrip($this->page, 'tekst', "document.querySelector('[data-path=\"kop\"] [data-slot=\"style\"]')?.textContent.trim() === 'Opmaak H2'");
    $heading = styledHeading();

    $shell->assertSeeIn('[data-path="kop"] [data-slot="level"]', 'H2')
        ->assertSeeIn('[data-path="kop"] [data-slot="level-hint"]', 'De opmaak bepaalt hoe de kop op de site eruitziet.')
        ->click('[data-path="kop"] [data-slot="level"]')
        ->assertVisible('[data-path="kop.tag"] [role="listbox"]')
        ->click('[data-path="kop"] [data-slot="style"]')
        ->assertVisible('[data-path="kop.style"] [role="listbox"]')
        ->assertMissing('[data-path="kop.tag"] [role="listbox"]')
        ->click('[data-path="kop.style"] [role="option"]:nth-child(2)');

    expect($shell->script(waitUntil("{$heading}?.getAttribute('data-heading-style') === 'h3'")))->toBeTrue();

    $shell->script(markFrame());
    $shell->click('[data-path="kop"] [data-slot="level"]')
        ->click('[data-path="kop.tag"] [role="option"]:nth-child(7)');

    expect($shell->script(waitUntil(frameReloaded()." && {$heading}?.localName === 'span' && {$heading}.getAttribute('data-heading-style') === 'h3'")))->toBeTrue()
        ->and(draftOf($this->page, 'tekst')['values']['kop'] ?? null)->toBe(['text' => 'Trainen', 'tag' => 'span', 'style' => 'h3']);

    $shell->assertNoJavaScriptErrors();
});

it('gives the title of every card a style of its own', function (): void {
    $workbench = app(StripTypes::class)->all();
    app()->instance(StripTypes::class, new StripTypes([...$workbench, new Poster]));
    app('view')->addLocation(__DIR__.'/../Fixtures/views');

    $page = Page::factory()->published()->at('/affiche')->withStrips([
        storedStrip('hero', ['kop' => ['text' => 'Welkom bij de club', 'tag' => 'h1']], id: 'hero'),
        storedStrip('poster', ['kop' => ['text' => 'Open dag', 'tag' => 'h1'], 'kaarten' => [
            ['id' => '7e3a4b5c-6d7e-4f8a-8b9c-1d2e3f4a5b6c', 'titel' => ['text' => 'Trainen', 'tag' => 'h3']],
            ['id' => '8f4b5c6d-7e8f-4a9b-9c0d-2e3f4a5b6c7d', 'titel' => ['text' => 'Spelen', 'tag' => 'h3']],
        ]], id: 'poster'),
    ])->create(['title' => 'Affiche']);

    $this->actingAs(Editor::factory()->withRoles(Role::ContentManager)->create(), 'made-cms');
    $shell = openStrip($page, 'poster', "document.querySelectorAll('[data-path=\"kaarten\"] li').length === 2");
    $titles = siteInFrame()."?.querySelectorAll('[data-cms-strip=\"poster\"] [data-cms-field=\"titel\"]')";

    $shell->click('[data-path="kaarten"] li:nth-child(2) [data-slot="edit"]')
        ->assertSeeIn('[data-path="kaarten.1.titel"] [data-slot="style"]', 'Opmaak H3')
        ->assertSeeIn('[data-path="kaarten.1.titel"] [data-slot="level-hint"]', 'Het niveau (H3) stelt de SEO-specialist in. De tekst en de opmaak kies je zelf.')
        ->click('[data-path="kaarten.1.titel"] [data-slot="style"]')
        ->click('[data-path="kaarten.1.titel.style"] [role="option"]:nth-child(1)');

    expect($shell->script(waitUntil("{$titles}?.[1]?.getAttribute('data-heading-style') === 'h2'")))->toBeTrue()
        ->and($shell->script("[...{$titles}].map((title) => title.localName + ' ' + title.getAttribute('data-heading-style'))"))->toBe(['h3 h3', 'h3 h2']);

    $cards = draftOf($page, 'poster')['values']['kaarten'] ?? [];

    expect(array_column($cards, 'titel'))->toBe([
        ['text' => 'Trainen', 'tag' => 'h3', 'style' => 'h3'],
        ['text' => 'Spelen', 'tag' => 'h3', 'style' => 'h2'],
    ]);

    $shell->assertSeeIn('[data-path="kaarten.1.titel"] [data-slot="style"]', 'Opmaak H2')
        ->assertNoJavaScriptErrors();
});

it('gives a heading without styles no style to choose', function (): void {
    $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms');
    $shell = openStrip($this->page, 'hero', "document.querySelector('[data-path=\"kop\"] [data-slot=\"level\"]')?.textContent.trim() === 'H1'");

    $shell->assertMissing('[data-path="kop"] [data-slot="style"]')
        ->assertMissing('[data-path="kop.style"]')
        ->assertSeeIn('[data-path="kop"] [data-slot="level-hint"]', 'Op de site ziet de kop er hetzelfde uit, welk niveau je ook kiest.');

    expect($shell->script(heroHeading()."?.hasAttribute('data-heading-style')"))->toBeFalse();

    $shell->assertNoJavaScriptErrors();
});
