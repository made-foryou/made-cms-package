<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Strips\Fields\Text;
use Made\CmsPackage\Content\Strips\StripTypes;
use Made\CmsPackage\Tests\Fixtures\Strips\InlineStripType;

beforeEach(function (): void {
    useWorkbenchSite();

    $this->public = usePublicFolder();
    $this->page = Page::factory()->published()->at('/')->create(['title' => 'Home']);

    $this->actingAs(Editor::factory()->create(), 'made-cms');
});

/**
 * A strip type of the catalogue with a single field.
 */
function catalogueType(string $key, string $label, ?string $category = null, ?string $preview = null, ?string $description = null): InlineStripType
{
    return new InlineStripType($key, [Text::make('kop')], $label, $category, $preview, $description);
}

/**
 * Binds a catalogue of the given strip types, with the order of its categories.
 *
 * @param  list<InlineStripType>  $types
 * @param  list<string>  $categories
 */
function useCatalogue(array $types, array $categories = []): void
{
    app()->instance(StripTypes::class, new StripTypes($types, $categories));
}

/**
 * The twelve strip types of the design (21.x): four categories and three types without one.
 *
 * @return list<InlineStripType>
 */
function designCatalogue(): array
{
    return [
        catalogueType('hero', 'Hero', 'Kop van de pagina', 'cms/strips/hero.webp', 'Grote kop met een korte introductie.'),
        catalogueType('cijfers', 'Cijfers', 'Tekst en beeld', 'cms/strips/cijfers.webp'),
        catalogueType('over', 'Over ons', 'Tekst en beeld', 'cms/strips/over.webp'),
        catalogueType('teams', 'Teams', 'Tekst en beeld'),
        catalogueType('faq', 'Veelgestelde vragen', 'Tekst en beeld', 'cms/strips/faq.webp'),
        catalogueType('lid', 'Lid worden', 'Oproep'),
        catalogueType('nieuwsbrief', 'Nieuwsbrief', 'Oproep'),
        catalogueType('train', 'Trainingstijden', 'Contact', description: 'Avonden met tijd en toelichting.'),
        catalogueType('locatie', 'Locatie', 'Contact'),
        catalogueType('contact', 'Contact', 'Contact', description: 'Formulier waarvan de berichten in het CMS komen.'),
        catalogueType('cafe', 'Café', description: 'De kantine en haar openingstijden.'),
        catalogueType('icons', 'Icons'),
        catalogueType('sponsors', 'Sponsors'),
    ];
}

/**
 * The catalogue of the edit shell of an empty page, opened with "Eerste strook toevoegen".
 */
function openStripCatalogue(Page $page, bool $dark = false): mixed
{
    $shell = visit('/made-cms/pages/'.$page->id.'/edit');

    if ($dark) {
        $shell = $shell->inDarkMode();
    }

    $shell->click('[data-slot="structure-first"]');

    expect($shell->script(waitUntil("! document.querySelector('[data-slot=\"catalogue\"]').hidden")))->toBeTrue();

    return $shell;
}

/**
 * A JavaScript expression for the visible headings of the catalogue: the name and the number of each.
 */
function catalogueHeadings(): string
{
    return "[...document.querySelectorAll('.soortgroep:not([hidden]) .soortkop')].map((heading) => heading.querySelector('[data-slot=\"group-name\"]').textContent + ' ' + heading.querySelector('[data-slot=\"group-count\"]').textContent)";
}

/**
 * A JavaScript expression for the names of the visible cards of the catalogue, in order.
 */
function catalogueNames(): string
{
    return "[...document.querySelectorAll('[data-slot=\"catalogue-types\"] .soortkaart:not([hidden])')].filter((card) => ! card.closest('[hidden]')).map((card) => card.querySelector('[data-slot=\"type-name\"]').textContent)";
}

it('groups the strip types by category in the order of the site, the types without one last under Overig', function (): void {
    useCatalogue(designCatalogue(), ['Kop van de pagina', 'Tekst en beeld', 'Oproep', 'Contact']);

    $shell = openStripCatalogue($this->page);

    expect($shell->script('() => '.catalogueHeadings()))->toBe([
        'Kop van de pagina 1', 'Tekst en beeld 4', 'Oproep 2', 'Contact 3', 'Overig 3',
    ])->and($shell->script('() => '.catalogueNames()))->toBe([
        'Hero', 'Cijfers', 'Over ons', 'Teams', 'Veelgestelde vragen', 'Lid worden', 'Nieuwsbrief',
        'Contact', 'Locatie', 'Trainingstijden', 'Café', 'Icons', 'Sponsors',
    ])->and($shell->script("() => document.querySelector('.soortgroep').getAttribute('aria-labelledby') === document.querySelector('.soortkop').id"))->toBeTrue()
        ->and($shell->script("() => document.querySelector('.soortkop').textContent"))->toBe('Kop van de pagina 1');

    $shell->assertAttribute('[data-slot="catalogue-search"]', 'placeholder', 'Zoek op naam of categorie')
        ->assertNoJavaScriptErrors();
});

it('shows the picture of a strip type above its name, in its own shape up to 12:5, as a sign only', function (): void {
    previewPicture($this->public, 'cms/strips/hero.webp', 1440, 600);
    previewPicture($this->public, 'cms/strips/cijfers.webp', 1440, 158);
    previewPicture($this->public, 'cms/strips/faq.webp', 1440, 994);
    useCatalogue(designCatalogue(), ['Kop van de pagina', 'Tekst en beeld', 'Oproep', 'Contact']);

    $shell = openStripCatalogue($this->page);

    expect($shell->script(waitUntil("document.querySelectorAll('.soortkaart-beeld.klaar').length === 3")))->toBeTrue()
        ->and($shell->script(<<<'JS'
            () => [...document.querySelectorAll('.soortkaart.met-beeld')].map((card) => {
                const picture = card.querySelector('.soortkaart-beeld');
                const image = picture.querySelector('img');

                return [
                    card.querySelector('[data-slot="type-name"]').textContent,
                    Math.round(parseFloat(picture.style.aspectRatio) * 1000) / 1000,
                    picture.getAttribute('aria-hidden'),
                    image.getAttribute('alt'),
                    image.getAttribute('loading'),
                    image.naturalWidth,
                    picture.compareDocumentPosition(card.querySelector('.soortkaart-tekst')) === Node.DOCUMENT_POSITION_FOLLOWING,
                ];
            })
            JS))->toBe([
            ['Hero', 2.4, 'true', '', 'lazy', 1440, true],
            ['Cijfers', 9.114, 'true', '', 'lazy', 1440, true],
            ['Veelgestelde vragen', 2.4, 'true', '', 'lazy', 1440, true],
        ]);

    $shell->assertNoJavaScriptErrors();
});

it('shows a strip type without a picture as a card without one, also when its file is missing', function (): void {
    previewPicture($this->public, 'cms/strips/hero.webp');
    useCatalogue(designCatalogue());

    $shell = openStripCatalogue($this->page);

    expect($shell->script(<<<'JS'
        () => [...document.querySelectorAll('[data-slot="catalogue-types"] .soortkaart')]
            .filter((card) => card.querySelector('.soortkaart-beeld') !== null || card.classList.contains('met-beeld'))
            .map((card) => card.querySelector('[data-slot="type-name"]').textContent)
        JS))->toBe(['Hero']);
});

it('leaves no broken picture when a picture does not load', function (): void {
    previewPicture($this->public, 'cms/strips/hero.webp');
    previewPicture($this->public, 'cms/strips/cijfers.webp');
    useCatalogue(designCatalogue());

    $shell = visit('/made-cms/pages/'.$this->page->id.'/edit');

    // The shell knows the picture, but it is gone by the time the catalogue opens: the browser gets a 404.
    unlink($this->public.'/cms/strips/cijfers.webp');
    $shell->click('[data-slot="structure-first"]');

    expect($shell->script(waitUntil("document.querySelector('.soortkaart-beeld.klaar') !== null")))->toBeTrue()
        ->and($shell->script(waitUntil('document.querySelectorAll(".soortkaart-beeld").length === 1')))->toBeTrue()
        ->and($shell->script(<<<'JS'
            () => {
                const card = [...document.querySelectorAll('.soortkaart')].find((each) => each.querySelector('[data-slot="type-name"]').textContent === 'Cijfers');

                return [card.classList.contains('met-beeld'), card.querySelector('img') === null];
            }
            JS))->toBe([false, true]);
});

it('finds a strip type by its name, its explanation or its category, whatever the capitals and accents', function (): void {
    useCatalogue(designCatalogue(), ['Kop van de pagina', 'Tekst en beeld', 'Oproep', 'Contact']);

    $shell = openStripCatalogue($this->page);

    $shell->type('[data-slot="catalogue-search"]', 'CONTACT');

    expect($shell->script(waitUntil(catalogueNames().".join() === 'Contact,Locatie,Trainingstijden'")))->toBeTrue()
        ->and($shell->script('() => '.catalogueHeadings()))->toBe(['Contact 3']);

    $shell->assertSeeIn('[data-slot="catalogue-found"]', '3 soorten bij “CONTACT”')
        ->assertAttribute('[data-slot="catalogue-result"]', 'role', 'status');

    $shell->type('[data-slot="catalogue-search"]', 'cafe');

    expect($shell->script(waitUntil(catalogueNames().".join() === 'Café'")))->toBeTrue();
    $shell->assertSeeIn('[data-slot="catalogue-found"]', '1 soort bij “cafe”');

    $shell->type('[data-slot="catalogue-search"]', 'berichten');

    expect($shell->script(waitUntil(catalogueNames().".join() === 'Contact'")))->toBeTrue();

    $shell->type('[data-slot="catalogue-search"]', 'over');

    expect($shell->script(waitUntil(catalogueNames().".join() === 'Over ons,Café,Icons,Sponsors'")))->toBeTrue()
        ->and($shell->script('() => '.catalogueHeadings()))->toBe(['Tekst en beeld 1', 'Overig 3']);
});

it('says when the search finds nothing and clears it again', function (): void {
    useCatalogue(designCatalogue(), ['Kop van de pagina', 'Tekst en beeld', 'Oproep', 'Contact']);

    $shell = openStripCatalogue($this->page);

    $shell->type('[data-slot="catalogue-search"]', 'garage');

    expect($shell->script(waitUntil("! document.querySelector('[data-slot=\"catalogue-none\"]').hidden")))->toBeTrue();

    $shell->assertSeeIn('[data-slot="catalogue-none"]', 'Geen strook gevonden voor “garage”. Probeer een andere naam of een categorie.')
        ->assertMissing('[data-slot="catalogue-found"]:not([hidden])')
        ->click('[data-slot="catalogue-clear"]');

    expect($shell->script(waitUntil(catalogueNames().'.length === 13')))->toBeTrue()
        ->and($shell->script("() => document.activeElement === document.querySelector('[data-slot=\"catalogue-search\"]') && document.activeElement.value === ''"))->toBeTrue()
        ->and($shell->script("() => document.querySelector('[data-slot=\"catalogue-none\"]').hidden"))->toBeTrue();
});

it('keeps one list as before while no strip type has a category', function (): void {
    useCatalogue(array_map(
        static fn (int $n): InlineStripType => catalogueType('strook-'.$n, 'Strook '.$n),
        range(1, 10),
    ));

    $shell = openStripCatalogue($this->page);

    expect($shell->script("() => document.querySelectorAll('.soortgroep').length"))->toBe(0)
        ->and($shell->script('() => '.catalogueNames().'.length'))->toBe(10);

    $shell->assertAttribute('[data-slot="catalogue-search"]', 'placeholder', 'Zoek op naam')
        ->type('[data-slot="catalogue-search"]', 'garage');

    expect($shell->script(waitUntil("! document.querySelector('[data-slot=\"catalogue-none\"]').hidden")))->toBeTrue();
    $shell->assertSeeIn('[data-slot="catalogue-none"]', 'Geen strook gevonden voor “garage”. Probeer een andere naam.');
});

it('jumps to a category from 20 strip types in 4 categories, and hides the row while searching', function (): void {
    $types = [];

    foreach (['Kop van de pagina', 'Tekst en beeld', 'Oproep', null] as $group => $category) {
        foreach (range(1, 5) as $n) {
            $types[] = catalogueType('strook-'.$group.'-'.$n, 'Strook '.$group.'.'.$n, $category);
        }
    }

    useCatalogue($types, ['Kop van de pagina', 'Tekst en beeld', 'Oproep']);

    $shell = openStripCatalogue($this->page)->resize(1280, 800);

    expect($shell->script("() => [...document.querySelectorAll('[data-slot=\"catalogue-jump\"] .soortchip')].map((chip) => chip.textContent)"))
        ->toBe(['Kop van de pagina', 'Tekst en beeld', 'Oproep', 'Overig']);

    $shell->assertAttribute('[data-slot="catalogue-jump"]', 'aria-label', 'Spring naar een categorie')
        ->click('[data-slot="catalogue-jump"] .soortchip:text-is("Overig")');

    expect($shell->script(waitUntil(<<<'JS'
        document.activeElement?.matches('.soortkop')
            && document.activeElement.textContent.startsWith('Overig')
            && document.activeElement.getBoundingClientRect().top >= document.querySelector('[data-slot="catalogue-jump"]').getBoundingClientRect().bottom - 1
            && document.activeElement.getBoundingClientRect().top < 400
        JS)))->toBeTrue();

    $shell->type('[data-slot="catalogue-search"]', 'oproep');

    expect($shell->script(waitUntil("document.querySelector('[data-slot=\"catalogue-jump\"]').hidden")))->toBeTrue();
});

it('shows no row to jump with fewer than 20 strip types', function (): void {
    $types = [];

    foreach (['Kop van de pagina', 'Tekst en beeld', 'Oproep', null] as $group => $category) {
        foreach (range(1, $group === 3 ? 4 : 5) as $n) {
            $types[] = catalogueType('strook-'.$group.'-'.$n, 'Strook '.$group.'.'.$n, $category);
        }
    }

    useCatalogue($types);

    $shell = openStripCatalogue($this->page);

    expect($shell->script("() => document.querySelector('[data-slot=\"catalogue-jump\"]').hidden"))->toBeTrue()
        ->and($shell->script("() => document.querySelectorAll('.soortgroep').length"))->toBe(4);
});

it('follows the dark colours of the system, the picture as the site shows it', function (): void {
    previewPicture($this->public, 'cms/strips/hero.webp');
    useCatalogue(designCatalogue(), ['Kop van de pagina', 'Tekst en beeld', 'Oproep', 'Contact']);

    $shell = openStripCatalogue($this->page, dark: true);

    expect($shell->script(waitUntil("document.querySelector('.soortkaart-beeld.klaar') !== null")))->toBeTrue()
        ->and($shell->script(<<<'JS'
            () => {
                const style = (selector) => getComputedStyle(document.querySelector(selector));

                return [
                    style('.soortkaart-beeld img').filter,
                    style('.soortkaart-beeld').backgroundColor,
                    style('.soortkop').textTransform,
                ];
            }
            JS))->toBe(['none', 'rgba(243, 241, 232, 0.08)', 'uppercase']);

    $shell->assertNoJavaScriptErrors();
});
