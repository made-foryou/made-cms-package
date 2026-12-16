<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Dom\Element;
use Dom\HTMLDocument;
use Dom\Node;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\MediaFolder;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Strips\Fields\RichText;
use Made\CmsPackage\Content\Strips\Fields\Text;
use Made\CmsPackage\Content\Strips\StripTypes;
use Made\CmsPackage\Http\Controllers\Access\LauncherAssetController;
use Made\CmsPackage\Tests\Fixtures\Collections\InlineCollection;
use Made\CmsPackage\Tests\Fixtures\PageTypes\Valid\TeamPage;
use Made\CmsPackage\Tests\Fixtures\Strips\Banner;
use Made\CmsPackage\Tests\Fixtures\Strips\InlineStripType;
use Made\CmsPackage\Tests\Fixtures\Strips\Valid\Hero;
use Made\CmsPackage\Tests\Fixtures\Strips\Valid\Nested\Cards;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost', 'app.name' => 'TTV Merwestad']);
    useStripTypes();
});

/**
 * The configuration the edit shell hands to its script.
 *
 * @return array<string, mixed>
 */
function editShellConfig(string $html): array
{
    preg_match('/<script type="application\/json" data-config>(.*?)<\/script>/s', $html, $match);

    /** @var array<string, mixed> */
    return json_decode($match[1] ?? 'null', true, flags: JSON_THROW_ON_ERROR);
}

it('opens the edit shell of a page at an address under the cms prefix', function (): void {
    $page = Page::factory()->at('/over-ons')->create();

    expect(route('made-cms-package.pages.edit', ['page' => $page], false))->toBe('/made-cms/pages/'.$page->id.'/edit');
});

it('opens the edit shell for every role that opens the pages screen', function (Role $role): void {
    $page = Page::factory()->at('/over-ons')->create(['title' => 'Over ons']);

    $this->actingAs(Editor::factory()->withRoles($role)->create(), 'made-cms')
        ->get('made-cms/pages/'.$page->id.'/edit')
        ->assertOk()
        ->assertSee('<title>Over ons bewerken · TTV Merwestad</title>', false);
})->with(Role::cases());

it('sends a guest to the login page', function (): void {
    $page = Page::factory()->at('/over-ons')->create();

    $this->get('made-cms/pages/'.$page->id.'/edit')
        ->assertRedirect(route('made-cms-package.login'));
});

it('answers 404 for a page that does not exist', function (): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('made-cms/pages/'.missingId().'/edit')
        ->assertNotFound();
});

it('is never stored by a cache, framed or indexed', function (): void {
    $page = Page::factory()->at('/over-ons')->create();

    $response = $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('made-cms/pages/'.$page->id.'/edit')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertDontSee('<made-cms-launcher', false);

    expect($response->headers->getCacheControlDirective('no-store'))->toBeTrue();
});

it('shows the page in the edit mode of the site in a frame', function (string $path, string $src): void {
    $page = Page::factory()->at($path)->create(['title' => 'Over ons']);

    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('made-cms/pages/'.$page->id.'/edit')
        ->assertSee('<iframe class="bewerkframe" src="'.$src.'" title="De pagina Over ons zoals bezoekers hem zien" name="made-cms-site"></iframe>', false);
})->with([
    'home' => ['/', '/?made-cms=edit'],
    'page' => ['/over-ons', '/over-ons?made-cms=edit'],
]);

it('says there is nothing to show for a page without an address', function (): void {
    $page = Page::factory()->create();

    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('made-cms/pages/'.$page->id.'/edit')
        ->assertDontSee('<iframe', false)
        ->assertSee('Deze pagina heeft nog geen adres op de site');
});

it('names the site, the page and its status in the bar', function (): void {
    $draft = Page::factory()->at('/concept')->create(['title' => 'Nieuw']);
    $live = Page::factory()->published()->at('/over-ons')->create(['title' => 'Over ons']);
    $editor = Editor::factory()->create();

    $this->actingAs($editor, 'made-cms')
        ->get('made-cms/pages/'.$draft->id.'/edit')
        ->assertSeeInOrder(['TTV Merwestad', 'Nieuw', '<span class="status" data-slot="bar-page">Concept</span>', 'Voorvertoning', 'Publiceren'], false)
        ->assertSee('href="/made-cms/start"', false);

    $this->actingAs($editor, 'made-cms')
        ->get('made-cms/pages/'.$live->id.'/edit')
        ->assertSee('<span class="status live" data-slot="bar-page">Live</span>', false);
});

it('links the bar back to the page in the pages screen and names the way to the start page', function (): void {
    $page = Page::factory()->published()->at('/over-ons')->create(['title' => 'Over ons']);
    $editor = Editor::factory()->create();

    $response = $this->actingAs($editor, 'made-cms')->get('made-cms/pages/'.$page->id.'/edit');
    $html = (string) $response->getContent();

    $response->assertSeeInOrder(['data-slot="bar-pages"', 'Pagina’s', 'TTV Merwestad', 'Voorvertoning', 'data-slot="bar-stop"', 'Bewerken stoppen', 'data-slot="bar-publish"'], false);

    expect($html)->toContain('href="/made-cms/pages/'.$page->id.'"')
        ->and($html)->toContain('title="Naar de startpagina van Made CMS"')
        ->and($html)->toContain('aria-label="Naar de startpagina van Made CMS"');
});

it('lets stopping go to the page as visitors see it, without the edit mode', function (): void {
    $page = Page::factory()->published()->at('/over-ons')->create();

    $response = $this->actingAs(Editor::factory()->create(), 'made-cms')->get('made-cms/pages/'.$page->id.'/edit');
    $config = editShellConfig((string) $response->getContent());

    expect($config['exits'])->toBe(['stop' => '/over-ons', 'publish' => '/over-ons'])
        ->and($config['urls']['pages'])->toBe('/made-cms/pages/'.$page->id);

    $response->assertSee('data-slot="bar-stop" href="/over-ons"', false);
});

it('keeps the home page at its own address when stopping', function (): void {
    $page = Page::factory()->published()->at('/')->create();

    $config = editShellConfig((string) $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('made-cms/pages/'.$page->id.'/edit')->getContent());

    expect($config['exits']['stop'])->toBe('/');
});

it('lets stopping go to the pages screen for a page visitors do not see, and publishing to the site', function (): void {
    $page = Page::factory()->at('/concept')->create();
    $pages = '/made-cms/pages/'.$page->id;

    $response = $this->actingAs(Editor::factory()->create(), 'made-cms')->get('made-cms/pages/'.$page->id.'/edit');
    $config = editShellConfig((string) $response->getContent());

    expect($config['exits'])->toBe(['stop' => $pages, 'publish' => '/concept']);

    $response->assertSee('data-slot="bar-stop" href="'.$pages.'"', false);
});

it('lets both ways lead to the pages screen for a page without an address', function (): void {
    $page = Page::factory()->create();
    $pages = '/made-cms/pages/'.$page->id;

    $config = editShellConfig((string) $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('made-cms/pages/'.$page->id.'/edit')->getContent());

    expect($config['exits'])->toBe(['stop' => $pages, 'publish' => $pages]);
});

it('counts the changes of the draft in the bar and offers to publish or discard them', function (): void {
    $page = Page::factory()->published()->at('/over-ons')
        ->withStrips([storedStrip('cards', ['kop' => 'Teams'], id: 'a')])
        ->withDraft([storedStrip('cards', ['kop' => 'Onze teams'], id: 'a')])
        ->create();

    $response = $this->actingAs(Editor::factory()->create(), 'made-cms')->get('made-cms/pages/'.$page->id.'/edit');
    $html = (string) $response->getContent();

    $response->assertSeeInOrder(['Concept · 1 wijziging', 'Concept weggooien', 'Je wijziging gaat weg. De live versie blijft zoals hij is.', 'Ja, gooi het concept weg', 'Voorvertoning', 'Publiceren'], false)
        ->assertSee('href="/over-ons?made-cms=preview" target="_blank" rel="noopener"', false)
        ->assertSee(LauncherAssetController::url('bar.js'), false);

    expect($html)->toMatch('/<details class="bevestig bewerkbalk-weggooien" data-slot="bar-discard">/')
        ->and($html)->toMatch('/<button type="button" class="bewerkbalk-knop" data-slot="bar-publish">/');
});

it('hides discarding and disables publishing when everything is live', function (): void {
    $page = Page::factory()->published()->at('/over-ons')->withStrips([storedStrip('cards', id: 'a')])->create();

    $html = (string) $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('made-cms/pages/'.$page->id.'/edit')
        ->assertSee('Geen wijzigingen')
        ->getContent();

    expect($html)->toMatch('/<details class="bevestig bewerkbalk-weggooien" data-slot="bar-discard" hidden>/')
        ->and($html)->toMatch('/<button type="button" class="bewerkbalk-knop" data-slot="bar-publish" disabled>/');
});

it('shows a planned publication in place of Publiceren, with the way to publish at once or change the moment', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-11-27 14:00:00'));
    $page = Page::factory()->published()->at('/over-ons')
        ->withStrips([storedStrip('cards', ['kop' => 'Teams'], id: 'a')])
        ->withDraft([storedStrip('cards', ['kop' => 'Onze teams'], id: 'a')])
        ->scheduledAt(CarbonImmutable::parse('2026-12-14 09:00:00'))
        ->create();

    $html = (string) $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('made-cms/pages/'.$page->id.'/edit')->getContent();

    expect($html)->toMatch('/<button type="button" class="bewerkbalk-knop" data-slot="bar-publish" hidden>/')
        ->and($html)->toContain('<details class="bevestig bewerkbalk-gepland" data-slot="bar-scheduled">')
        ->and($html)->toContain('<summary class="bewerkbalk-knop" data-slot="bar-scheduled-summary">Gepland · 14 dec 09:00</summary>')
        ->and($html)->toContain('<p data-slot="bar-scheduled-text">Je concept gaat op 14 december om 09:00 live, met wat je tot dan wijzigt.</p>')
        ->and($html)->toContain('<a class="knop stil" data-slot="bar-scheduled-change" href="/made-cms/pages/'.$page->id.'#made-cms-basis">Moment wijzigen</a>')
        ->and($html)->toContain('<button type="button" class="knop" data-slot="bar-scheduled-publish">Toch nu publiceren</button>');
});

it('keeps the choice of a planned publication hidden without a plan', function (): void {
    $page = Page::factory()->published()->at('/over-ons')->withDraft([storedStrip('cards', id: 'a')])->create();

    $html = (string) $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('made-cms/pages/'.$page->id.'/edit')->getContent();

    expect($html)->toContain('<details class="bevestig bewerkbalk-gepland" data-slot="bar-scheduled" hidden>')
        ->and($html)->toMatch('/<button type="button" class="bewerkbalk-knop" data-slot="bar-publish">/');
});

it('offers no preview for a page without an address', function (): void {
    $page = Page::factory()->create();

    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('made-cms/pages/'.$page->id.'/edit')
        ->assertDontSee('made-cms=preview', false)
        ->assertDontSee('Voorvertoning');
});

it('hands the bar the addresses of the draft, its state and its texts', function (): void {
    $page = Page::factory()->at('/over-ons')->withDraft([storedStrip('hero', id: 'a')])->create();

    $config = editShellConfig((string) $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('made-cms/pages/'.$page->id.'/edit')
        ->getContent());

    expect($config['urls']['draft'])->toBe('/made-cms/pages/'.$page->id.'/draft')
        ->and($config['urls']['publish'])->toBe('/made-cms/pages/'.$page->id.'/publish')
        ->and($config['draft'])->toBe([
            'live' => false,
            'changes' => 1,
            'publishable' => true,
            'discardable' => true,
            'label' => 'Concept · 1 wijziging',
            'discard_text' => 'Je wijziging gaat weg.',
            'short_label' => '1 wijziging',
            'stop_title' => 'Deze pagina staat nog niet op de site',
            'stop_text' => 'Bezoekers zien hem pas na Publiceren. Je concept blijft bewaard. Je gaat terug naar Pagina’s.',
            'exits' => ['stop' => '/made-cms/pages/'.$page->id, 'publish' => '/over-ons'],
            'scheduled' => null,
        ])
        ->and($config['texts']['bar'])->toMatchArray([
            'live' => 'Live',
            'draft' => 'Concept',
            'published' => 'Gepubliceerd',
            'publish_invalid' => 'Niet gepubliceerd: :strip — :message',
            'saving' => 'Opslaan…',
            'uploading' => 'Foto uploadt…',
            'not_saved' => 'Niet opgeslagen: :strip — :message',
        ]);
});

it('hands the picker of a link its addresses and texts, the articles only on a site with a collection', function (): void {
    $page = Page::factory()->at('/over-ons')->create();
    $editor = Editor::factory()->create();

    $without = editShellConfig((string) $this->actingAs($editor, 'made-cms')->get('made-cms/pages/'.$page->id.'/edit')->getContent());
    useCollections();
    $with = editShellConfig((string) $this->actingAs($editor, 'made-cms')->get('made-cms/pages/'.$page->id.'/edit')->getContent());

    expect($without['urls']['link_target'])->toBe('/made-cms/pages/'.$page->id.'/links/target')
        ->and($without['urls']['media_files'])->toBe('/made-cms/media/files')
        ->and($without['urls']['link_articles'])->toBeNull()
        ->and($with['urls']['link_articles'])->toBe('/made-cms/pages/'.$page->id.'/links/articles')
        ->and($with['texts']['link'])->toMatchArray([
            'label' => ':field: :title, :sub. :action',
            'change' => 'Wijzigen',
            'choose' => 'Kiezen',
            'gone' => 'Deze bestemming bestaat niet meer',
            'gone_sub' => 'Kies een andere bestemming',
            'for' => 'voor :field · :place',
            'no_articles' => 'Geen bericht gevonden.',
            'no_files' => 'Geen document gevonden.',
            'file_folder' => 'map :folder',
            'clear' => ':field weghalen',
            'nothing' => 'Nog geen bestemming',
        ]);
});

it('puts the picker of a link in the shell once, with a kind Bericht only on a site with a collection', function (): void {
    $page = Page::factory()->at('/over-ons')->create();
    $editor = Editor::factory()->create();

    $without = (string) $this->actingAs($editor, 'made-cms')->get('made-cms/pages/'.$page->id.'/edit')->getContent();
    useCollections();
    $with = (string) $this->actingAs($editor, 'made-cms')->get('made-cms/pages/'.$page->id.'/edit')->getContent();

    expect(HTMLDocument::createFromString($with, LIBXML_NOERROR)->querySelectorAll('[data-edit-shell] > dialog[data-link-picker]')->length)->toBe(1)
        ->and($with)->toContain('Waar gaat de link heen?')
        ->and($with)->toContain('data-kind="article"')
        ->and($with)->toContain(LauncherAssetController::url('link-picker.js'))
        ->and($without)->not->toContain('data-kind="article"')
        ->and($without)->toContain('data-kind="phone"')
        ->and($without)->toContain('data-kind="file"');
});

it('lets the picker of a link upload a document into the folder chosen last, only when the library takes documents', function (): void {
    $page = Page::factory()->at('/over-ons')->create();
    $editor = Editor::factory()->create();
    $picker = fn (): ?Element => HTMLDocument::createFromString((string) $this->actingAs($editor, 'made-cms')->get('made-cms/pages/'.$page->id.'/edit')->getContent(), LIBXML_NOERROR)
        ->querySelector('dialog[data-link-picker]');

    $taking = $picker();
    $upload = json_decode((string) $taking?->querySelector('[data-upload]')?->getAttribute('data-config'), true);
    config(['made-cms-package.media.allowed_mimes' => ['image/jpeg']]);
    $refusing = $picker();

    expect($taking?->querySelector('[data-slot="link-picker-file-upload"]')?->textContent)->toBe('Uploaden')
        ->and($upload['kinds'] ?? null)->toBe(['document'])
        ->and($upload['one'] ?? null)->toBeTrue()
        ->and($taking?->querySelector('[data-part-of="file"]')?->textContent)->toContain('vervang je het in Media, dan verandert het hier mee')
        ->and($refusing?->querySelector('[data-kind="file"]'))->not->toBeNull()
        ->and($refusing?->querySelector('[data-upload]'))->toBeNull()
        ->and($refusing?->querySelector('[data-slot="link-picker-file-upload"]'))->toBeNull();
});

it('hands the strips of the working copy and the texts to the script', function (): void {
    $page = Page::factory()->at('/over-ons')
        ->withStrips([storedStrip('hero', id: 'a')])
        ->withDraft([storedStrip('hero', id: 'a'), storedStrip('cards', id: 'b', visible: false)])
        ->create();

    $config = editShellConfig((string) $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('made-cms/pages/'.$page->id.'/edit')
        ->getContent());

    expect($config['strips'])->toBe([
        ['id' => 'a', 'type' => 'hero', 'label' => 'Hero', 'visible' => true, 'known' => true, 'fields' => '7 velden', 'summary' => 'Welkom', 'headings' => [], 'heading_texts' => [], 'anchor' => 'hero'],
        ['id' => 'b', 'type' => 'cards', 'label' => 'Kaarten', 'visible' => false, 'known' => true, 'fields' => '1 veld', 'summary' => null, 'headings' => [], 'heading_texts' => [], 'anchor' => 'cards'],
    ])->and($config['counts'])->toBe('2 stroken, 1 verborgen')
        ->and($config['texts'])->toMatchArray([
            'position' => 'Strook :n van :m',
            'unknown' => 'Strook',
        ])->and($config['texts']['missing'])->toContain('data-cms-strip=":id"')
        ->and($config['texts']['missing_anchor'])->toContain('id=":anchor"');
});

it('hands the opbouw the catalogue of strip types, sorted by name, and the address to add a strip', function (): void {
    $page = Page::factory()->at('/over-ons')->create(['title' => 'Over ons']);

    $response = $this->actingAs(Editor::factory()->create(), 'made-cms')->get('made-cms/pages/'.$page->id.'/edit');
    $config = editShellConfig((string) $response->getContent());

    $response->assertSeeInOrder(['Opbouw', 'Over ons', 'Nog geen stroken', 'Deze pagina is nog leeg', 'Eerste strook toevoegen', '+ Strook toevoegen'])
        ->assertSee(LauncherAssetController::url('structure.js'), false);

    expect($config['types'])->toBe([
        ['key' => 'hero', 'label' => 'Hero', 'description' => null, 'fields' => '7 velden', 'category' => null, 'preview' => null],
        ['key' => 'cards', 'label' => 'Kaarten', 'description' => 'Een rij kaarten met een titel.', 'fields' => '1 veld', 'category' => null, 'preview' => null],
    ])->and($config['urls']['strips'])->toBe('/made-cms/pages/'.$page->id.'/strips')
        ->and($config['counts'])->toBe('Nog geen stroken')
        ->and($config['page'])->toBe(['title' => 'Over ons'])
        ->and($config['texts']['structure'])->toMatchArray([
            'grip' => ':strip, plek :n van :m. Verplaatsen met pijltje omhoog of omlaag.',
            'removed' => ':strip is verwijderd.',
        ]);
});

it('hands the opbouw the category and the picture of every strip type, in the order of the catalogue', function (): void {
    $public = usePublicFolder();
    previewPicture($public, 'cms/strips/hero.webp', 1440, 600);
    app()->instance(StripTypes::class, new StripTypes([
        new InlineStripType('icons', [Text::make('kop')], 'Icons'),
        new InlineStripType('cijfers', [Text::make('kop')], 'Cijfers', 'Tekst en beeld', 'cms/strips/ontbreekt.webp'),
        new InlineStripType('hero', [Text::make('kop')], 'Hero', 'Kop van de pagina', 'cms/strips/hero.webp'),
    ], ['Kop van de pagina', 'Tekst en beeld']));
    $page = Page::factory()->at('/over-ons')->create();

    $response = $this->actingAs(Editor::factory()->create(), 'made-cms')->get('made-cms/pages/'.$page->id.'/edit');
    $types = editShellConfig((string) $response->getContent())['types'];

    expect(array_column($types, 'key'))->toBe(['hero', 'cijfers', 'icons'])
        ->and(array_column($types, 'category'))->toBe(['Kop van de pagina', 'Tekst en beeld', null])
        ->and($types[0]['preview'])->toMatchArray(['width' => 1440, 'height' => 600])
        ->and($types[0]['preview']['url'] ?? '')->toContain('/cms/strips/hero.webp?v=')
        ->and($types[1]['preview'])->toBeNull()
        ->and($types[2]['preview'])->toBeNull();
});

it('hands the opbouw the texts of the catalogue for its categories and its search', function (): void {
    $page = Page::factory()->at('/over-ons')->create();

    $response = $this->actingAs(Editor::factory()->create(), 'made-cms')->get('made-cms/pages/'.$page->id.'/edit');

    expect(editShellConfig((string) $response->getContent())['texts']['structure'])->toMatchArray([
        'other' => 'Overig',
        'search_categories' => 'Zoek op naam of categorie',
        'found_one' => ':count soort bij “:query”',
        'found_many' => ':count soorten bij “:query”',
        'none' => 'Geen strook gevonden voor “:query”.',
        'none_try' => 'Probeer een andere naam.',
        'none_try_categories' => 'Probeer een andere naam of een categorie.',
    ]);
    $response->assertSee('Wis de zoekterm')->assertSee('Spring naar een categorie')->assertDontSee('Geen soort strook gevonden.');
});

it('hands the opbouw only the strip types the type of the page allows', function (): void {
    app()->instance(StripTypes::class, new StripTypes([new Hero, new Cards, new Banner]));
    usePageTypesWith(new TeamPage);
    $page = Page::factory()->at('/teams')->create(['type' => 'team']);

    $response = $this->actingAs(Editor::factory()->create(), 'made-cms')->get('made-cms/pages/'.$page->id.'/edit');

    expect(array_column(editShellConfig((string) $response->getContent())['types'], 'key'))->toBe(['hero', 'cards']);
});

it('hands the side panel the address of a strip, the csrf token and its texts', function (): void {
    $page = Page::factory()->at('/over-ons')->withDraft([storedStrip('hero', id: 'a')])->create();

    $response = $this->actingAs(Editor::factory()->create(), 'made-cms')->get('made-cms/pages/'.$page->id.'/edit');
    $config = editShellConfig((string) $response->getContent());

    expect($config['urls']['strip'])->toBe('/made-cms/pages/'.$page->id.'/strips/:strip')
        ->and($config['csrf_token'])->toBe(session()->token())
        ->and($config['texts']['hidden'])->toBe('Verborgen')
        ->and($config['texts']['panel'])->toMatchArray([
            'saved' => 'Opgeslagen als concept',
            'add' => ':item toevoegen',
            'position' => 'Item :n van :m',
        ]);

    $response->assertSee('Strook zichtbaar op de site')
        ->assertSee('Opslaan als concept')
        ->assertSee('<template data-field="rich_text">', false)
        ->assertSee(LauncherAssetController::url('panel.js'), false);
});

it('gives the media element of the side panel the upload field for one photo, into no folder, and its script', function (): void {
    $page = Page::factory()->at('/over-ons')->withDraft([storedStrip('hero', id: 'a')])->create();

    $response = $this->actingAs(Editor::factory()->create(), 'made-cms')->get('made-cms/pages/'.$page->id.'/edit');
    $html = (string) $response->getContent();
    $document = HTMLDocument::createFromString($html, LIBXML_NOERROR);
    // The panel clones the field from a template, so the shell holds none until an editor uploads.
    $template = static fn (string $selector): HTMLDocument => HTMLDocument::createFromString('<!doctype html><body>'.$document->querySelector($selector)?->innerHTML, LIBXML_NOERROR);
    $field = $template('template[data-part="upload"]')->querySelector('[data-upload]');
    $upload = json_decode((string) $field?->getAttribute('data-config'), true);

    expect($field?->getAttribute('aria-label'))->toBe('Foto uploaden')
        ->and($upload['one'] ?? null)->toBeTrue()
        ->and($upload['folder'] ?? null)->toBe(['id' => null, 'label' => 'Alle bestanden'])
        ->and($upload['urls'] ?? null)->toBe(['upload' => '/made-cms/media', 'alt' => '/made-cms/media/:media/alt'])
        // The only fields on the page are those of the picker: one photo, several from an item of a list, and one file
        // for each stand of a file field; and the one of a document in the picker of a link.
        ->and(array_map(
            static fn (Element $field): bool => $field->closest('dialog[data-media-picker]') !== null,
            iterator_to_array($document->querySelectorAll('[data-upload]')),
        ))->toBe([true, true, true, true, true, false])
        ->and($document->querySelectorAll('dialog[data-link-picker] [data-upload]')->length)->toBe(1)
        ->and($template('template[data-field="image"]')->querySelector('[data-slot="image-upload"]')?->textContent)->toBe('Uploaden')
        ->and($template('template[data-field="image"]')->querySelector('[data-slot="image-pick"]')?->textContent)->toBe('Kiezen uit media')
        // A file field has a media element of its own and the upload field of one file of its kinds per stand.
        ->and($template('template[data-field="file"]')->querySelector('[data-slot="file-empty"]')?->textContent)->toBe('Nog geen bestand')
        ->and(json_decode((string) $template('template[data-part="upload-document"]')->querySelector('[data-upload]')?->getAttribute('data-config'), true)['kinds'] ?? null)->toBe(['document'])
        ->and(json_decode((string) $template('template[data-part="upload-file"]')->querySelector('[data-upload]')?->getAttribute('data-config'), true)['kinds'] ?? null)->toBe(['document', 'video'])
        ->and($document->querySelector('[data-slot="upload-status"] [role="status"][data-slot="upload-status-text"]'))->not->toBeNull()
        ->and($document->querySelector('[data-slot="upload-status-close"]')?->getAttribute('aria-label'))->toBe('Melding sluiten')
        ->and(editShellConfig($html)['texts']['panel'])->toMatchArray([
            'image_alt' => 'Alt: :alt',
            'upload_done' => 'De foto staat in :place.',
        ])
        ->and(editShellConfig($html)['folder'])->toBeNull();

    $response->assertSee(LauncherAssetController::url('upload.js'), false);
});

it('gives the side panel a control for a number and one for an amount, with room for their units beside the input', function (string $type, string $keyboard, ?string $pattern): void {
    $page = Page::factory()->at('/over-ons')->create();

    $response = $this->actingAs(Editor::factory()->create(), 'made-cms')->get('made-cms/pages/'.$page->id.'/edit');
    $document = HTMLDocument::createFromString((string) $response->getContent(), LIBXML_NOERROR);
    $control = HTMLDocument::createFromString('<!doctype html><body>'.$document->querySelector('template[data-field="'.$type.'"]')?->innerHTML, LIBXML_NOERROR);
    $input = $control->querySelector('.veld > .getal > input[data-slot="input"]');

    expect($input?->getAttribute('type'))->toBe('text')
        ->and($input?->getAttribute('inputmode'))->toBe($keyboard)
        ->and($input?->getAttribute('pattern'))->toBe($pattern)
        ->and($input?->previousElementSibling?->getAttribute('data-slot'))->toBe('prefix')
        ->and($input?->nextElementSibling?->getAttribute('data-slot'))->toBe('suffix')
        ->and($control->querySelector('.veld > [data-slot="hint"]'))->not->toBeNull()
        ->and($control->querySelector('.veld > [data-slot="error"]'))->not->toBeNull();
})->with([
    'a number' => ['number', 'numeric', '\s*[+\-]?[0-9]+\s*'],
    'an amount' => ['money', 'decimal', null],
]);

it('gives long and rich text a button beside their label that enlarges the field', function (string $type): void {
    $page = Page::factory()->at('/over-ons')->create();

    $response = $this->actingAs(Editor::factory()->create(), 'made-cms')->get('made-cms/pages/'.$page->id.'/edit');
    $document = HTMLDocument::createFromString((string) $response->getContent(), LIBXML_NOERROR);
    $control = HTMLDocument::createFromString('<!doctype html><body>'.$document->querySelector('template[data-field="'.$type.'"]')?->innerHTML, LIBXML_NOERROR);
    $button = $control->querySelector('.veld > .veld-kop > button[data-slot="expand"]');

    expect($button?->previousElementSibling?->getAttribute('data-slot'))->toBe('label')
        ->and($button?->getAttribute('type'))->toBe('button')
        ->and($button?->getAttribute('aria-haspopup'))->toBe('dialog')
        ->and(trim((string) $button?->textContent))->toBe('Vergroten')
        ->and($control->querySelector('.veld > [data-slot="hint"]'))->not->toBeNull()
        ->and($control->querySelector('.veld > [data-slot="error"]'))->not->toBeNull();
})->with(['long text' => 'long_text', 'rich text' => 'rich_text']);

it('gives rich text a hidden button for a table and the buttons of a table below its toolbar', function (): void {
    $page = Page::factory()->at('/over-ons')->create();

    $response = $this->actingAs(Editor::factory()->create(), 'made-cms')->get('made-cms/pages/'.$page->id.'/edit');
    $document = HTMLDocument::createFromString((string) $response->getContent(), LIBXML_NOERROR);
    $control = HTMLDocument::createFromString('<!doctype html><body>'.$document->querySelector('template[data-field="rich_text"]')?->innerHTML, LIBXML_NOERROR);
    $button = $control->querySelector('.opmaak > [data-slot="toolbar"] > button[data-command="table"]');
    $bar = $control->querySelector('.opmaak > [data-slot="table"]');
    $label = static fn (string $command): ?string => $bar?->querySelector('[data-command="'.$command.'"]')?->getAttribute('aria-label');

    expect($button?->hasAttribute('hidden'))->toBeTrue()
        ->and($button?->getAttribute('aria-pressed'))->toBe('false')
        ->and(trim((string) $button?->textContent))->toBe('Tabel')
        // The buttons of a table stand between the toolbar with the blocks and the text, so Shift+Tab from the first
        // cell reaches them.
        ->and($bar?->previousElementSibling?->getAttribute('data-slot'))->toBe('blocks')
        ->and($bar?->nextElementSibling?->getAttribute('data-slot'))->toBe('link')
        ->and($bar?->nextElementSibling?->nextElementSibling?->getAttribute('data-slot'))->toBe('input')
        ->and($bar?->hasAttribute('hidden'))->toBeTrue()
        ->and($bar?->getAttribute('role'))->toBe('toolbar')
        ->and($bar?->getAttribute('aria-label'))->toBe('Tabel bewerken')
        ->and(array_map(
            static fn (Element $group): ?string => $group->getAttribute('aria-label'),
            iterator_to_array($bar?->querySelectorAll('[role="group"]') ?? []),
        ))->toBe(['Rij', 'Kolom'])
        ->and($label('row-above'))->toBe('Rij erboven toevoegen')
        ->and($label('row-below'))->toBe('Rij eronder toevoegen')
        ->and($label('row-remove'))->toBe('Rij weghalen')
        ->and($label('column-left'))->toBe('Kolom links toevoegen')
        ->and($label('column-right'))->toBe('Kolom rechts toevoegen')
        ->and($label('column-remove'))->toBe('Kolom weghalen')
        ->and($bar?->querySelector('[data-command="header"]')?->getAttribute('aria-pressed'))->toBe('false')
        ->and(trim((string) $bar?->querySelector('[data-command="table-remove"]')?->textContent))->toBe('Tabel weghalen')
        // The panel is a form: none of these buttons may send it.
        ->and(array_map(
            static fn (Element $each): string => $each->getAttribute('type') ?? '',
            iterator_to_array($bar?->querySelectorAll('button') ?? []),
        ))->each->toBe('button');
});

it('gives rich text a hidden line for the link under the caret, with the buttons that change it', function (): void {
    $page = Page::factory()->at('/over-ons')->create();

    $response = $this->actingAs(Editor::factory()->create(), 'made-cms')->get('made-cms/pages/'.$page->id.'/edit');
    $document = HTMLDocument::createFromString((string) $response->getContent(), LIBXML_NOERROR);
    $control = HTMLDocument::createFromString('<!doctype html><body>'.$document->querySelector('template[data-field="rich_text"]')?->innerHTML, LIBXML_NOERROR);
    $line = $control->querySelector('.opmaak > [data-slot="link"]');
    $change = $line?->querySelector('button[data-command="link-change"]');
    $remove = $line?->querySelector('button[data-command="link-remove"]');

    expect($line?->hasAttribute('hidden'))->toBeTrue()
        ->and($line?->getAttribute('role'))->toBe('group')
        ->and($line?->querySelector('[data-slot="link-title"]'))->not->toBeNull()
        ->and($line?->querySelector('[data-slot="link-sub"]'))->not->toBeNull()
        ->and(trim((string) $change?->textContent))->toBe('Wijzigen')
        ->and($change?->getAttribute('aria-label'))->toBe('Link wijzigen')
        ->and($change?->getAttribute('aria-haspopup'))->toBe('dialog')
        ->and(trim((string) $remove?->textContent))->toBe('Weghalen')
        ->and($remove?->getAttribute('aria-label'))->toBe('Link weghalen')
        // The picker of a link asks for the address, so the text holds no form of its own.
        ->and($control->querySelector('.opmaak input'))->toBeNull()
        ->and($control->querySelector('.opmaak button[data-command="link"]')?->getAttribute('aria-haspopup'))->toBe('dialog')
        ->and(array_map(
            static fn (Element $each): string => $each->getAttribute('type') ?? '',
            iterator_to_array($line?->querySelectorAll('button') ?? []),
        ))->each->toBe('button');
});

it('names the buttons of rich text after what they mean, not after how the site shows them', function (): void {
    $page = Page::factory()->at('/over-ons')->create();

    $response = $this->actingAs(Editor::factory()->create(), 'made-cms')->get('made-cms/pages/'.$page->id.'/edit');
    $document = HTMLDocument::createFromString((string) $response->getContent(), LIBXML_NOERROR);
    $control = HTMLDocument::createFromString('<!doctype html><body>'.$document->querySelector('template[data-field="rich_text"]')?->innerHTML, LIBXML_NOERROR);
    $button = static fn (string $command): ?Element => $control->querySelector('.opmaak > [data-slot="toolbar"] > button[data-command="'.$command.'"]');
    // What an editor reads on a button, without the marker in front of it.
    $words = static fn (string $command): string => trim(implode('', array_map(
        static fn (Node $node): string => $node instanceof Element && $node->hasAttribute('aria-hidden') ? '' : (string) $node->textContent,
        iterator_to_array($button($command)?->childNodes ?? []),
    )));

    expect(array_map(
        static fn (Element $each): ?string => $each->getAttribute('data-command'),
        iterator_to_array($control->querySelectorAll('.opmaak > [data-slot="toolbar"] > button[data-command]')),
    ))->toBe(['bold', 'emphasis', 'link', 'bullets', 'numbers', 'table'])
        ->and($button('emphasis')?->getAttribute('aria-label'))->toBe('Nadruk')
        ->and($button('emphasis')?->getAttribute('title'))->toBe('Nadruk: de site bepaalt hoe dat eruitziet.')
        // The panel gives the explanation an id and points the button at it.
        ->and(trim((string) $button('emphasis')?->querySelector('[data-slot="emphasis-explained"]')?->textContent))->toBe('De site bepaalt hoe nadruk eruitziet.')
        ->and($button('emphasis')?->getAttribute('aria-pressed'))->toBe('false')
        ->and($words('bullets'))->toBe('Opsomming')
        ->and($words('numbers'))->toBe('Genummerde lijst')
        ->and($button('numbers')?->getAttribute('aria-pressed'))->toBe('false')
        ->and($button('numbers')?->getAttribute('type'))->toBe('button');
});

it('gives rich text a hidden choice of block first in its toolbar, with its list below the toolbar', function (): void {
    $page = Page::factory()->at('/over-ons')->create();

    $response = $this->actingAs(Editor::factory()->create(), 'made-cms')->get('made-cms/pages/'.$page->id.'/edit');
    $document = HTMLDocument::createFromString((string) $response->getContent(), LIBXML_NOERROR);
    $control = HTMLDocument::createFromString('<!doctype html><body>'.$document->querySelector('template[data-field="rich_text"]')?->innerHTML, LIBXML_NOERROR);
    $button = $control->querySelector('.opmaak > [data-slot="toolbar"] > button[data-slot="block"]');
    $list = $control->querySelector('.opmaak > [data-slot="blocks"]');

    expect($button?->previousElementSibling)->toBeNull()
        ->and($button?->hasAttribute('hidden'))->toBeTrue()
        ->and($button?->getAttribute('type'))->toBe('button')
        ->and($button?->getAttribute('aria-haspopup'))->toBe('listbox')
        ->and($button?->getAttribute('aria-expanded'))->toBe('false')
        ->and($button?->getAttribute('data-disabled-title'))->toBe('In een lijst of tabel staat alleen gewone tekst.')
        ->and($button?->querySelector('[data-slot="block-name"]'))->not->toBeNull()
        ->and($list?->previousElementSibling?->getAttribute('data-slot'))->toBe('toolbar')
        ->and($list?->getAttribute('role'))->toBe('listbox')
        ->and($list?->getAttribute('aria-label'))->toBe('Soort tekst')
        ->and($list?->hasAttribute('hidden'))->toBeTrue();
});

it('gives a heading its level and a hidden style next to its name, with their lists and the style its own error', function (): void {
    $page = Page::factory()->at('/over-ons')->create();

    $response = $this->actingAs(Editor::factory()->create(), 'made-cms')->get('made-cms/pages/'.$page->id.'/edit');
    $document = HTMLDocument::createFromString((string) $response->getContent(), LIBXML_NOERROR);
    $control = HTMLDocument::createFromString('<!doctype html><body>'.$document->querySelector('template[data-field="heading"]')?->innerHTML, LIBXML_NOERROR);
    $slots = static fn (string $selector): array => array_map(
        static fn (Element $element): ?string => $element->getAttribute('data-slot'),
        iterator_to_array($control->querySelectorAll($selector)),
    );
    $style = $control->querySelector('.kopveld-kop button[data-slot="style"]');
    $styles = $control->querySelector('[data-slot="style-choice"] > [data-slot="styles"]');
    $hint = $control->querySelector('[data-slot="level-hint"]');

    expect($slots('.kopveld > *'))->toBe(['choice', 'style-choice', 'parts', 'hint', 'emphasis-hint', 'level-hint', 'error'])
        ->and($slots('.kopveld-keuze > *'))->toBe([null, 'levels', 'error'])
        ->and($slots('.kopveld-kop > *'))->toBe(['label', null])
        ->and($slots('.kopveld-pillen > *'))->toBe(['level', 'level-fixed', 'style'])
        ->and($slots('[data-slot="style-choice"] > *'))->toBe(['styles', 'error'])
        ->and($style?->hasAttribute('hidden'))->toBeTrue()
        ->and($style?->getAttribute('type'))->toBe('button')
        ->and($style?->getAttribute('aria-haspopup'))->toBe('listbox')
        ->and($style?->getAttribute('aria-expanded'))->toBe('false')
        ->and($style?->querySelector('[data-slot="style-name"]'))->not->toBeNull()
        ->and($styles?->getAttribute('role'))->toBe('listbox')
        ->and($styles?->getAttribute('aria-label'))->toBe('Opmaak van de kop')
        ->and($styles?->hasAttribute('hidden'))->toBeTrue()
        ->and($hint?->getAttribute('data-choose-style'))->toBe('Het niveau is voor Google en schermlezers. De opmaak bepaalt hoe de kop op de site eruitziet.')
        ->and($hint?->getAttribute('data-item-style'))->toBe('Geldt voor dit item. Het niveau is voor Google en schermlezers; de opmaak bepaalt hoe de kop eruitziet.')
        ->and(editShellConfig((string) $response->getContent())['texts']['panel'])->toMatchArray([
            'style_name' => 'Opmaak :style',
            'style_choose' => 'Opmaak van de kop: :style. Wijzigen',
            'level_fixed_style_hint' => 'Het niveau (:level) stelt de SEO-specialist in. De tekst en de opmaak kies je zelf.',
        ]);
});

it('puts the large window of a field in the shell, after the crop step', function (): void {
    $page = Page::factory()->at('/over-ons')->create();

    $response = $this->actingAs(Editor::factory()->create(), 'made-cms')->get('made-cms/pages/'.$page->id.'/edit');
    $document = HTMLDocument::createFromString((string) $response->getContent(), LIBXML_NOERROR);
    $dialog = $document->querySelector('[data-edit-shell] > dialog[data-expand]');
    $title = $dialog?->querySelector('h2[data-slot="expand-title"]');

    expect($dialog?->getAttribute('aria-modal'))->toBe('true')
        ->and($dialog?->previousElementSibling?->hasAttribute('data-media-crop'))->toBeTrue()
        ->and($title?->getAttribute('id'))->not->toBeEmpty()
        ->and($dialog?->getAttribute('aria-labelledby'))->toBe($title?->getAttribute('id'))
        ->and($dialog?->querySelector('[data-slot="expand-place"]'))->not->toBeNull()
        ->and($dialog?->querySelector('[data-slot="expand-body"]'))->not->toBeNull()
        ->and($dialog?->querySelector('button[data-slot="expand-close"]')?->getAttribute('aria-label'))->toBe('Sluiten')
        ->and(trim((string) $dialog?->querySelector('button[data-slot="expand-done"]')?->textContent))->toBe('Klaar')
        // While open, the window stands in the form of the side panel: none of its buttons may send that form.
        ->and(array_map(
            static fn (Element $button): string => $button->getAttribute('type') ?? '',
            iterator_to_array($dialog?->querySelectorAll('button') ?? []),
        ))->each->toBe('button');
});

it('puts the picker of an image in the shell, after the side panel, with its script', function (): void {
    $page = Page::factory()->at('/over-ons')->create();

    $response = $this->actingAs(Editor::factory()->create(), 'made-cms')->get('made-cms/pages/'.$page->id.'/edit');
    $document = HTMLDocument::createFromString((string) $response->getContent(), LIBXML_NOERROR);
    $dialog = $document->querySelector('[data-edit-shell] > dialog[data-media-picker]');
    $browser = json_decode((string) $dialog?->querySelector('[data-media]')?->getAttribute('data-config'), true);

    expect($dialog?->getAttribute('aria-modal'))->toBe('true')
        ->and($dialog?->previousElementSibling?->getAttribute('class'))->toBe('bewerkromp')
        ->and($browser['kind'] ?? null)->toBe('image')
        ->and($browser)->toHaveKey('folder', null)
        ->and($browser['urls']['files'] ?? null)->toBe('/made-cms/media/files');

    $response->assertSee(LauncherAssetController::url('media.js'), false);
});

it('puts the crop step in the shell, after the picker, with its script', function (): void {
    $page = Page::factory()->at('/over-ons')->create();

    $response = $this->actingAs(Editor::factory()->create(), 'made-cms')->get('made-cms/pages/'.$page->id.'/edit');
    $document = HTMLDocument::createFromString((string) $response->getContent(), LIBXML_NOERROR);
    $dialog = $document->querySelector('[data-edit-shell] > dialog[data-media-crop]');

    expect($dialog?->getAttribute('aria-modal'))->toBe('true')
        ->and($dialog?->previousElementSibling?->hasAttribute('data-media-picker'))->toBeTrue();

    $response->assertSee(LauncherAssetController::url('crop.js'), false);
});

it('lets only an editor who opens the media library move a file in the crop step', function (Role $role, bool $moves): void {
    $page = Page::factory()->at('/over-ons')->create();

    $html = (string) $this->actingAs(Editor::factory()->withRoles($role)->create(), 'made-cms')->get('made-cms/pages/'.$page->id.'/edit')->getContent();
    $dialog = HTMLDocument::createFromString($html, LIBXML_NOERROR)->querySelector('dialog[data-media-crop]');

    expect(json_decode((string) $dialog?->getAttribute('data-config'), true)['moves'] ?? null)->toBe($moves)
        ->and($dialog?->querySelector('[data-slot="crop-folder"]') !== null)->toBe($moves);
})->with([
    'content manager' => [Role::ContentManager, true],
    'owner' => [Role::Owner, false],
    'seo specialist' => [Role::SeoSpecialist, false],
]);

it('gives the side panel the folder the editor chose last in the picker', function (): void {
    $teams = MediaFolder::factory()->create(['name' => 'Teams']);
    $page = Page::factory()->at('/over-ons')->create();
    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->putJson('made-cms/media/chosen-folder', ['folder' => $teams->id])
        ->assertNoContent();

    $html = (string) $this->get('made-cms/pages/'.$page->id.'/edit')->getContent();

    $browser = HTMLDocument::createFromString($html, LIBXML_NOERROR)->querySelector('dialog[data-media-picker] [data-media]');

    expect(editShellConfig($html)['folder'])->toBe(['id' => $teams->id, 'name' => 'Teams'])
        ->and(json_decode((string) $browser?->getAttribute('data-config'), true)['folder'] ?? null)->toBe(['id' => $teams->id, 'name' => 'Teams']);
});

it('tells the side panel whether the editor chooses the level of a heading: whoever opens Meta-overzicht', function (Role $role, bool $chooses): void {
    $page = Page::factory()->at('/over-ons')->create();

    $response = $this->actingAs(Editor::factory()->withRoles($role)->create(), 'made-cms')->get('made-cms/pages/'.$page->id.'/edit');

    expect(editShellConfig((string) $response->getContent())['heading_levels'])->toBe($chooses);
})->with([
    'admin' => [Role::Admin, true],
    'seo specialist' => [Role::SeoSpecialist, true],
    'webmaster' => [Role::Webmaster, false],
    'content manager' => [Role::ContentManager, false],
    'owner' => [Role::Owner, false],
]);

it('hands the edit shell the fields of every strip that are headings', function (): void {
    app()->instance(StripTypes::class, new StripTypes([new Banner]));
    $page = Page::factory()->at('/over-ons')->withDraft([storedStrip('banner', id: 'a')])->create();

    $config = editShellConfig((string) $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('made-cms/pages/'.$page->id.'/edit')
        ->getContent());

    expect($config['strips'][0]['headings'])->toBe([
        ['path' => 'kop', 'list' => null],
        ['path' => 'kaarten.*.titel', 'list' => 'Kaarten'],
    ]);
});

it('hands the edit shell the rich text of every strip that takes sub-headings', function (): void {
    app()->instance(StripTypes::class, new StripTypes([new InlineStripType('tekst', [RichText::make('tekst')->headings(['h3'])])]));
    $page = Page::factory()->at('/over-ons')->withDraft([storedStrip('tekst', id: 'a')])->create();

    $config = editShellConfig((string) $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('made-cms/pages/'.$page->id.'/edit')
        ->getContent());

    expect($config['strips'][0]['heading_texts'])->toBe([['path' => 'tekst', 'list' => null]]);
});

it('gives whoever opens Meta-overzicht the tab Koppen next to the opbouw, with its texts and script', function (Role $role): void {
    $page = Page::factory()->at('/over-ons')->create();

    $response = $this->actingAs(Editor::factory()->withRoles($role)->create(), 'made-cms')->get('made-cms/pages/'.$page->id.'/edit');
    $config = editShellConfig((string) $response->getContent());

    $response->assertSee('role="tablist"', false)
        ->assertSee('data-slot="headings"', false)
        ->assertSeeInOrder(['Opbouw', 'Koppen'])
        ->assertSee('Koppen op deze pagina, in volgorde')
        ->assertSee(LauncherAssetController::url('headings.js'), false);

    expect($config['texts']['headings'])->toMatchArray([
        'no_h1' => 'Geen H1 op deze pagina',
        'source_site' => 'vast in de site',
        'source_strip' => 'vast in de strook',
    ])->and($config['texts']['headings']['levels'])->toBe([
        'h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'h6' => 'H6', 'span' => 'span',
    ]);
})->with([Role::Admin, Role::SeoSpecialist]);

it('leaves the tab Koppen out for an editor who does not open Meta-overzicht', function (Role $role): void {
    $page = Page::factory()->at('/over-ons')->create();

    $response = $this->actingAs(Editor::factory()->withRoles($role)->create(), 'made-cms')->get('made-cms/pages/'.$page->id.'/edit');

    $response->assertDontSee('role="tablist"', false)
        ->assertDontSee('data-slot="headings"', false)
        ->assertDontSee(LauncherAssetController::url('headings.js'), false);

    expect(editShellConfig((string) $response->getContent())['texts'])->not->toHaveKey('headings');
})->with([Role::ContentManager, Role::Webmaster, Role::Owner]);

it('speaks English when the launcher locale is English', function (): void {
    config(['made-cms-package.launcher.locale' => 'en']);
    $page = Page::factory()->at('/over-ons')->create(['title' => 'About']);

    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('made-cms/pages/'.$page->id.'/edit')
        ->assertSee('<title>Edit About · TTV Merwestad</title>', false)
        ->assertSee('Layout')
        ->assertSee('Add the first strip')
        ->assertSee('<span class="status" data-slot="bar-page">Draft</span>', false);
});

it('opens the shell with the strip of its address chosen', function (): void {
    $page = Page::factory()->at('/over-ons')->withDraft([storedStrip('hero', id: 'a'), storedStrip('cards', id: 'b')])->create();

    $config = editShellConfig((string) $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('made-cms/pages/'.$page->id.'/edit?strip=b')->getContent());

    expect($config['chosen'])->toBe('b');
});

it('opens the shell at the structure for a strip it cannot choose', function (string $query): void {
    $page = Page::factory()->at('/over-ons')->withDraft([storedStrip('hero', id: 'a'), storedStrip('weg', id: 'c')])->create();

    $config = editShellConfig((string) $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('made-cms/pages/'.$page->id.'/edit'.$query)->getContent());

    expect($config['chosen'])->toBeNull();
})->with([
    'no strip' => [''],
    'a strip that is not on the page' => ['?strip=zz'],
    'a strip whose type left the catalogue' => ['?strip=c'],
    'an empty strip' => ['?strip='],
    'a list' => ['?strip[]=a'],
]);

it('opens the shell at the overview Koppen for an editor who chooses the level of a heading', function (Role $role, string $query, ?string $view): void {
    $page = Page::factory()->at('/over-ons')->withDraft([storedStrip('hero', id: 'a')])->create();

    $config = editShellConfig((string) $this->actingAs(Editor::factory()->withRoles($role)->create(), 'made-cms')
        ->get('made-cms/pages/'.$page->id.'/edit'.$query)->getContent());

    expect($config['view'])->toBe($view);
})->with([
    'the seo specialist' => [Role::SeoSpecialist, '?view=headings', 'headings'],
    'the admin, with a strip chosen too' => [Role::Admin, '?view=headings&strip=a', 'headings'],
    'the content manager, who has no overview Koppen' => [Role::ContentManager, '?view=headings', null],
    'no view' => [Role::SeoSpecialist, '', null],
    'another view' => [Role::SeoSpecialist, '?view=structure', null],
    'a list' => [Role::SeoSpecialist, '?view[]=headings', null],
]);

/**
 * The edit shell of a page for an admin who saw the notes up to a version, while 0.2.0 runs.
 *
 * @param  array<string, mixed>  $news  what the notes of 0.2.0 hold besides
 */
function editShellAfterSeeing(string $seen, array $news = []): string
{
    useReleaseNotes([
        '0.1.0' => [...releaseNote('2026-11-27', new: ['first' => 'Bewerken op de site']), 'title' => 'De eerste versie'],
        '0.2.0' => [
            ...releaseNote('2026-12-02', new: ['meta' => ['title' => 'Meta-overzicht', 'screen' => 'meta-tags']]),
            'bar' => 'Onder meer het Meta-overzicht',
            ...$news,
        ],
    ]);
    runningPackage('v0.2.0');
    $page = Page::factory()->at('/over-ons')->create();

    return (string) test()->actingAs(Editor::factory()->withRoles(Role::Admin)->sawWhatsNew($seen)->create(), 'made-cms')
        ->get('made-cms/pages/'.$page->id.'/edit')
        ->assertOk()
        ->getContent();
}

it('says in a line under the bar that the cms was updated, with the half sentence of the news', function (): void {
    $html = editShellAfterSeeing('0.1.0');
    $document = HTMLDocument::createFromString($html, LIBXML_NOERROR);

    expect($html)
        ->toContain('<div class="bewerkbalk-nieuws" role="status" data-whats-new-news>')
        ->toContain('<span class="bewerkbalk-nieuws-tekst"><strong>Made CMS is bijgewerkt.</strong><span class="lang"> Onder meer het Meta-overzicht.</span></span>')
        ->toContain('<a class="bewerkbalk-link" href="/made-cms/whats-new" target="_blank" rel="noopener" data-whats-new-open>Lees wat er nieuw is</a>')
        ->toContain('<button type="button" class="bewerkbalk-link bewerkbalk-nieuws-sluit" aria-label="Melding sluiten" data-whats-new-dismiss>Sluiten</button>')
        // A refusal of the bar goes first: the line follows it, so css hides the line while the refusal shows.
        ->and($document->querySelector('header#made-cms-balk[tabindex="-1"] > [data-slot="bar-notice"] ~ .bewerkbalk-nieuws'))->not->toBeNull();
});

it('says only that the cms was updated when the news has no half sentence for the bar', function (): void {
    expect(editShellAfterSeeing('0.1.0', ['bar' => null]))
        ->toContain('<span class="bewerkbalk-nieuws-tekst"><strong>Made CMS is bijgewerkt.</strong></span>');
});

it('puts the panel of what is new after the shell, with its links in a new tab and the focus back on the bar', function (): void {
    config(['made-cms-package.mail.help_url' => 'https://example.com/hulp']);
    $html = editShellAfterSeeing('0.1.0');
    $document = HTMLDocument::createFromString($html, LIBXML_NOERROR);
    $dialog = $document->querySelector('[data-edit-shell] ~ dialog.nieuwpaneel[data-whats-new]');

    expect($dialog?->getAttribute('data-return'))->toBe('made-cms-balk')
        ->and($dialog?->querySelector('.uitgave-link')?->getAttribute('target'))->toBe('_blank')
        ->and($dialog?->querySelector('.uitgave-link')?->getAttribute('rel'))->toBe('noopener')
        ->and(trim((string) $dialog?->querySelector('.uitgave-link')?->textContent))->toBe('Naar Meta-overzicht (opent in een nieuw tabblad)')
        ->and($dialog?->querySelector('.nieuwpaneel-voet a')?->getAttribute('target'))->toBe('_blank')
        ->and(trim((string) $dialog?->querySelector('.nieuwpaneel-voet a')?->textContent))->toBe('Alle versies bekijken (opent in een nieuw tabblad)')
        ->and(trim((string) $dialog?->querySelector('.nieuwpaneel-voet p')?->textContent))->toBe('Je wijzigingen blijven staan.')
        ->and($html)->not->toContain('Stuur MADE een bericht')
        ->toMatch('/<script type="module" src="\/made-cms\/launcher\/whats-new\.js\?v=[0-9a-f]{12}"/');
});

it('leaves the line out of the edit shell without news, but keeps the panel the account menu opens', function (): void {
    expect(editShellAfterSeeing('0.2.0'))
        ->not->toContain('bewerkbalk-nieuws')
        ->not->toContain('data-whats-new-news')
        ->toContain('<dialog class="nieuwpaneel"')
        ->toContain('whats-new.js');
});

it('says in English that the cms was updated', function (): void {
    config(['made-cms-package.launcher.locale' => 'en']);
    $html = editShellAfterSeeing('0.1.0');

    expect($html)
        ->toContain('<strong>Made CMS was updated.</strong>')
        ->toContain('data-whats-new-open>Read what’s new</a>')
        ->toContain('aria-label="Close this notice" data-whats-new-dismiss>Close</button>')
        ->toContain('(opens in a new tab)')
        ->toContain('Your changes stay.');
});

describe('an article of a collection', function (): void {
    beforeEach(function (): void {
        useCollections();
    });

    it('goes back to the screen of the article and says it is in the news', function (): void {
        $article = Page::factory()->article(newsOverview())->at('/nieuws/open-dag')->withDraft([storedStrip('hero', id: 'a')])->create(['title' => 'Open dag']);

        $response = $this->actingAs(Editor::factory()->create(), 'made-cms')->get('made-cms/pages/'.$article->id.'/edit')->assertOk();
        $config = editShellConfig((string) $response->getContent());

        $response->assertSee('<a class="bewerkbalk-terug" data-slot="bar-pages" href="/made-cms/news/'.$article->id.'" aria-label="Terug naar Nieuws in Made CMS">', false)
            ->assertSee('<span data-slot="bar-pages-text">Nieuws</span>', false);

        expect($config['urls']['pages'])->toBe('/made-cms/news/'.$article->id)
            ->and($config['draft']['exits'])->toBe(['stop' => '/made-cms/news/'.$article->id, 'publish' => '/nieuws/open-dag'])
            ->and($config['draft']['stop_text'])->toBe('Bezoekers zien hem pas na Publiceren. Je concept blijft bewaard. Je gaat terug naar Nieuws.')
            ->and($config['texts']['bar']['pages_waiting'])->toBe('Terug naar Nieuws, even wachten');
    });

    it('names the screen of the article after the label the site gives its collection', function (): void {
        useCollectionsWith(new InlineCollection('nieuws', name: 'Blog'));
        $article = Page::factory()->article(newsOverview())->at('/nieuws/open-dag')->withDraft([storedStrip('hero', id: 'a')])->create(['title' => 'Open dag']);

        $response = $this->actingAs(Editor::factory()->create(), 'made-cms')->get('made-cms/pages/'.$article->id.'/edit')->assertOk();
        $config = editShellConfig((string) $response->getContent());

        $response->assertSee('aria-label="Terug naar Blog in Made CMS"', false)
            ->assertSee('<span data-slot="bar-pages-text">Blog</span>', false);

        expect($config['draft']['stop_text'])->toEndWith('Je gaat terug naar Blog.')
            ->and($config['texts']['bar']['pages_waiting'])->toBe('Terug naar Blog, even wachten')
            ->and(json_encode($config['texts']['bar']))->not->toContain(':screen');
    });

    it('changes the moment of a planned article in its card Publiceren', function (): void {
        $article = Page::factory()->article(newsOverview())->at('/nieuws/open-dag')->withDraft([storedStrip('hero', id: 'a')])
            ->scheduledAt(now()->addDay())->create(['title' => 'Open dag']);

        $this->actingAs(Editor::factory()->create(), 'made-cms')->get('made-cms/pages/'.$article->id.'/edit')
            ->assertSee('<a class="knop stil" data-slot="bar-scheduled-change" href="/made-cms/news/'.$article->id.'#made-cms-publiceren">Moment wijzigen</a>', false);
    });

    it('names an article without the asterisks of its emphasis, in the tab, the bar, the frame and the opbouw', function (): void {
        $article = Page::factory()->article(newsOverview())->at('/nieuws/open-dag')->create(['title' => 'De *open* dag']);

        $response = $this->actingAs(Editor::factory()->create(), 'made-cms')->get('made-cms/pages/'.$article->id.'/edit')->assertOk();

        $response->assertSee('<title>De open dag bewerken', false)
            ->assertSee('<span class="bewerkbalk-pagina">De open dag</span>', false)
            ->assertSee('<h2 data-slot="head-name">De open dag</h2>', false)
            ->assertDontSee('*open*', false);

        expect(editShellConfig((string) $response->getContent())['page']['title'])->toBe('De open dag');
    });

    it('offers the strip types of the collection', function (): void {
        $article = Page::factory()->article(newsOverview())->at('/nieuws/open-dag')->create();

        $config = editShellConfig((string) $this->actingAs(Editor::factory()->create(), 'made-cms')
            ->get('made-cms/pages/'.$article->id.'/edit')
            ->getContent());

        expect(array_column($config['types'], 'key'))->toBe(['hero']);
    });
});
