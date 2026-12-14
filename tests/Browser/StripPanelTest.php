<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Storage;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\MediaUsage;
use Made\CmsPackage\Content\Models\Page;

const KNOP_LID = '0a3e5b9c-1d2f-4a6b-8c7d-9e0f1a2b3c4d';
const KNOP_MEER = '1b4f6c0d-2e3a-4b7c-9d8e-0f1a2b3c4d5e';

beforeEach(function (): void {
    useWorkbenchSite();

    $this->page = Page::factory()->published()->at('/')->withStrips([
        storedStrip('hero', [
            'kop' => 'Welkom bij de club',
            'knoppen' => [
                ['id' => KNOP_LID, 'knop' => ['text' => 'Lid worden', 'link' => ['url' => '/lid-worden']]],
                ['id' => KNOP_MEER, 'knop' => ['text' => 'Meer ontdekken', 'link' => ['url' => '#over-ons']]],
            ],
        ], id: 'hero'),
        storedStrip('cards', ['kop' => 'Wat we doen', 'kaarten' => [['id' => KNOP_LID, 'titel' => 'Trainen']]], id: 'cards'),
    ])->create(['title' => 'Home']);

    $this->actingAs(Editor::factory()->create(), 'made-cms');
});

it('builds the fields of the chosen strip and saves what the editor types as the draft', function (): void {
    $shell = openStrip($this->page, 'hero', "document.querySelector('[data-path=\"kop\"] input')?.value === 'Welkom bij de club'");

    $shell->assertSeeIn('[data-path="label"]', 'Korte regel boven de kop.')
        ->assertSeeIn('[data-path="knoppen"]', '2 van maximaal 2')
        ->assertSeeIn('[data-path="knoppen"] li:nth-child(1)', 'Lid worden')
        ->type('[data-path="kop"] input', 'Samen tafeltennissen');

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and($shell->script(waitUntil("document.querySelector('.bewerkframe').contentDocument?.querySelector('[data-cms-strip=\"hero\"] h2')?.textContent === 'Samen tafeltennissen'")))->toBeTrue()
        ->and(draftOf($this->page, 'hero')['values']['kop'] ?? null)->toBe(['text' => 'Samen tafeltennissen', 'tag' => 'h2'])
        ->and(Page::query()->findOrFail($this->page->id)->strips[0]['values']['kop'] ?? null)->toBe('Welkom bij de club');

    $shell->assertNoJavaScriptErrors();
});

it('opens an item of a list with a breadcrumb and saves it when the editor is done', function (): void {
    $shell = openStrip($this->page, 'hero', "document.querySelectorAll('[data-path=\"knoppen\"] li').length === 2");

    $shell->click('[data-path="knoppen"] li:nth-child(1) [data-slot="edit"]')
        ->assertSeeIn('[data-slot="crumb-strip"]', 'Hero')
        ->assertSeeIn('[data-slot="crumb-list"]', 'Knoppen')
        ->assertSeeIn('[data-slot="crumb-item"]', 'Lid worden')
        ->assertSeeIn('[data-slot="item-position"]', 'Item 1 van 2')
        ->type('[data-path="knoppen.0.knop.text"] input', 'Word lid')
        ->assertSeeIn('[data-slot="crumb-item"]', 'Word lid')
        ->click('[data-slot="done"]');

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue();

    $shell->assertSeeIn('[data-path="knoppen"] li:nth-child(1)', 'Word lid');

    expect(draftOf($this->page, 'hero')['values']['knoppen'][0] ?? null)->toBe([
        'id' => KNOP_LID,
        'knop' => ['text' => 'Word lid', 'link' => linkTo('/lid-worden')],
    ]);

    $shell->assertNoJavaScriptErrors();
});

it('moves an item with the arrow keys on its grip', function (): void {
    $shell = openStrip($this->page, 'hero', "document.querySelectorAll('[data-path=\"knoppen\"] li').length === 2");

    $shell->keys('[data-path="knoppen"] li:nth-child(1) [data-slot="grip"]', 'ArrowDown');

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(array_column(draftOf($this->page, 'hero')['values']['knoppen'] ?? [], 'id'))->toBe([KNOP_MEER, KNOP_LID])
        ->and($shell->script("() => document.activeElement?.getAttribute('aria-label')"))->toBe('Verplaats Lid worden');

    $shell->assertSeeIn('[data-slot="announce"]', 'Lid worden staat nu op plek 2 van 2.')
        ->assertNoJavaScriptErrors();
});

it('hides a strip on the site and lets the editor show it again', function (): void {
    $shell = openStrip($this->page, 'hero', "document.querySelector('#paneel-zichtbaar')?.checked === true");

    $shell->uncheck('#paneel-zichtbaar');

    expect($shell->script(waitUntil("! document.querySelector('.bewerkframe').contentDocument?.querySelector('[data-cms-strip=\"hero\"]') && document.querySelector('.bewerkframe').contentDocument?.querySelector('[data-cms-strip=\"cards\"]')")))->toBeTrue()
        ->and(draftOf($this->page, 'hero')['visible'] ?? null)->toBeFalse();

    $shell->assertSeeIn('[data-slot="head-position"]', 'Strook 1 van 2 · Verborgen');

    $shell->withinFrame('.bewerkframe', fn ($frame) => $frame->click('[data-strip="cards"]'));

    // A hidden strip is not on the site: the opbouw lists it with its label, and "Bewerken" chooses it.
    $shell->assertSeeIn('[data-slot="head-name"]', 'Kaarten')
        ->click('[data-slot="structure-back"]')
        ->assertSeeIn('[data-strip="hero"] [data-slot="row-hidden"]', 'Verborgen')
        ->click('[data-strip="hero"] [data-slot="row-edit"]')
        ->assertSeeIn('[data-slot="head-name"]', 'Hero')
        ->check('#paneel-zichtbaar');

    expect($shell->script(waitUntil("document.querySelector('.bewerkframe').contentDocument?.querySelector('[data-cms-strip=\"hero\"]') !== null")))->toBeTrue()
        ->and(draftOf($this->page, 'hero')['visible'] ?? null)->toBeTrue();

    $shell->assertNoJavaScriptErrors();
});

it('shows why a value is refused once the editor leaves the field', function (): void {
    $shell = openStrip($this->page, 'hero', "document.querySelector('[data-path=\"kop\"] input')?.value === 'Welkom bij de club'");

    $shell->type('[data-path="kop"] input', '')
        ->click('[data-path="label"] input');

    expect($shell->script(waitUntil("document.querySelector('[data-path=\"kop.text\"] > [data-slot=\"error\"]')?.textContent === 'Vul Kop in.'")))->toBeTrue();

    $shell->assertSeeIn('[data-slot="status"]', 'Niet opgeslagen: 1 veld klopt nog niet.')
        ->assertAttribute('[data-path="kop"] input', 'aria-invalid', 'true');

    expect(Page::query()->findOrFail($this->page->id)->draft_strips)->toBeNull();

    $shell->assertNoJavaScriptErrors();
});

it('formats text with the toolbar of a rich text field', function (string $command, string $html): void {
    $shell = openStrip($this->page, 'hero', "document.querySelector('[data-path=\"intro\"] [contenteditable]') !== null");

    $shell->type('[data-path="intro"] [contenteditable]', 'Wij spelen');
    $shell->script("() => { const editor = document.querySelector('[data-path=\"intro\"] [contenteditable]'); editor.focus(); const range = document.createRange(); range.selectNodeContents(editor); const selection = getSelection(); selection.removeAllRanges(); selection.addRange(range); }");
    $shell->click('[data-path="intro"] [data-command="'.$command.'"]');

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftOf($this->page, 'hero')['values']['intro'] ?? null)->toBe($html)
        ->and($shell->script("() => [...document.querySelectorAll('[data-path=\"intro\"] [data-slot=\"toolbar\"] [aria-pressed=\"true\"]')].map((button) => button.dataset.command)"))->toBe([$command]);

    $shell->assertNoJavaScriptErrors();
})->with([
    'bold' => ['bold', '<p><strong>Wij spelen</strong></p>'],
    'emphasis' => ['emphasis', '<p><em>Wij spelen</em></p>'],
    'bullets' => ['bullets', '<ul><li>Wij spelen</li></ul>'],
    'numbers' => ['numbers', '<ol><li>Wij spelen</li></ol>'],
]);

it('tells what emphasis does on the button that gives it', function (): void {
    $shell = openStrip($this->page, 'hero', "document.querySelector('[data-path=\"intro\"] [contenteditable]') !== null");

    expect($shell->script("() => { const button = document.querySelector('[data-path=\"intro\"] [data-command=\"emphasis\"]'); return document.getElementById(button.getAttribute('aria-describedby'))?.textContent.trim() ?? null; }"))
        ->toBe('De site bepaalt hoe nadruk eruitziet.');

    $shell->assertNoJavaScriptErrors();
});

it('links text in a rich text field only to an address the browser reads as one of its own', function (string $address, ?string $href): void {
    $shell = openStrip($this->page, 'hero', "document.querySelector('[data-path=\"intro\"] [contenteditable]') !== null");

    $shell->type('[data-path="intro"] [contenteditable]', 'Lees meer');
    $shell->script("() => { const editor = document.querySelector('[data-path=\"intro\"] [contenteditable]'); editor.focus(); const range = document.createRange(); range.selectNodeContents(editor); const selection = getSelection(); selection.removeAllRanges(); selection.addRange(range); }");
    $shell->click('[data-path="intro"] [data-command="link"]');
    $shell->script('() => { document.querySelector(\'[data-path="intro"] [data-slot="link-input"]\').value = '.json_encode($address, JSON_THROW_ON_ERROR).'; }');
    $shell->click('[data-path="intro"] [data-command="link-apply"]');

    expect($shell->script("() => document.querySelector('[data-path=\"intro\"] [contenteditable] a')?.getAttribute('href') ?? null"))->toBe($href);

    $shell->assertNoJavaScriptErrors();
})->with([
    'an address on the site' => ['/lid-worden', '/lid-worden'],
    'a script behind a tab' => ["java\tscript:alert(1)", null],
    'a script behind a line break' => ["java\nscript:alert(1)", null],
    'another site without a scheme' => ['//example.org/lid-worden', null],
    'another site behind a backslash' => ['/\\example.org/lid-worden', null],
]);

it('adds an item that links to a page of the site', function (): void {
    $about = Page::factory()->published()->atPosition(1)->at('/over-ons')->create(['title' => 'Over ons']);

    $shell = openStrip($this->page, 'cards', "document.querySelectorAll('[data-path=\"kaarten\"] li').length === 1");

    $shell->click('[data-path="kaarten"] [data-slot="add"]')
        ->assertSeeIn('[data-slot="item-position"]', 'Item 2 van 2')
        ->type('[data-path="kaarten.1.titel"] input', 'Over de club')
        ->click('[data-path="kaarten.1.link"] .linkknop')
        ->type('[data-slot="link-picker-page-search"]', 'Over');

    expect($shell->script(waitUntil("[...document.querySelectorAll('[data-slot=\"link-picker-pages\"] .linkrij')].length === 1")))->toBeTrue();

    $shell->click('[data-slot="link-picker-pages"] .linkrij')
        ->click('[data-slot="link-picker-use"]');

    expect($shell->script(waitUntil("document.querySelector('[data-path=\"kaarten.1.link\"] [data-slot=\"link-sub\"]').textContent === 'Pagina · /over-ons'")))->toBeTrue();

    $shell->assertSeeIn('[data-path="kaarten.1.link"] [data-slot="link-title"]', 'Over ons')
        ->click('[data-slot="done"]');

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue();

    $kaarten = draftOf($this->page, 'cards')['values']['kaarten'] ?? [];

    expect($kaarten[1]['titel'] ?? null)->toBe(['text' => 'Over de club', 'tag' => 'h3'])
        ->and($kaarten[1]['link'] ?? null)->toBe(['link' => Link::query()->where('page_id', $about->id)->sole()->id])
        ->and($kaarten[1]['id'] ?? null)->toBeString();

    $shell->assertNoJavaScriptErrors();
});

it('undoes the saved changes of a strip one step at a time', function (): void {
    $shell = openStrip($this->page, 'hero', "document.querySelector('[data-path=\"kop\"] input')?.value === 'Welkom bij de club'");
    $heading = "document.querySelector('.bewerkframe').contentDocument?.querySelector('[data-cms-strip=\"hero\"] h2')?.textContent";

    expect($shell->script("() => document.querySelector('[data-slot=\"undo\"]').disabled"))->toBeTrue();

    $shell->type('[data-path="kop"] input', 'Samen');

    expect($shell->script(waitUntil(savedAsDraft()." && {$heading} === 'Samen'")))->toBeTrue();

    $shell->type('[data-path="kop"] input', 'Samen tafeltennissen');

    expect($shell->script(waitUntil("{$heading} === 'Samen tafeltennissen' && document.querySelector('[data-slot=\"bar-state\"]').textContent === 'Concept · 1 wijziging'")))->toBeTrue();

    $shell->click('[data-slot="undo"]');

    // The frame and the field follow the step back at once; the draft only once the panel saved it.
    expect($shell->script(waitUntil("{$heading} === 'Samen' && document.querySelector('[data-path=\"kop\"] input').value === 'Samen' && ".savedAsDraft())))->toBeTrue()
        ->and(draftOf($this->page, 'hero')['values']['kop'] ?? null)->toBe(['text' => 'Samen', 'tag' => 'h2']);

    $shell->assertSeeIn('[data-slot="announce"]', 'De laatste wijziging is ongedaan gemaakt.')
        ->click('[data-slot="undo"]');

    expect($shell->script(waitUntil("{$heading} === 'Welkom bij de club' && document.querySelector('[data-slot=\"bar-state\"]').textContent === 'Geen wijzigingen'")))->toBeTrue()
        ->and($shell->script("() => [document.querySelector('[data-path=\"kop\"] input').value, document.querySelector('[data-slot=\"undo\"]').disabled]"))->toBe(['Welkom bij de club', true])
        ->and(draftOf($this->page, 'hero')['values']['kop'] ?? null)->toBe('Welkom bij de club');

    $shell->assertNoJavaScriptErrors();
});

it('never puts markup the package did not clean into the site in the frame when it undoes a change', function (): void {
    $this->page->update(['draft_strips' => [
        storedStrip('hero', ['kop' => 'Welkom bij de club', 'intro' => '<p>Welkom</p><img src="x" onerror="parent.document.body.dataset.geschreven = \'ja\'">'], id: 'hero'),
        storedStrip('cards', ['kop' => 'Wat we doen'], id: 'cards'),
    ]]);
    $shell = openStrip($this->page, 'hero', "document.querySelector('[data-path=\"intro\"] [contenteditable]')?.textContent === 'Welkom'");
    $intro = "document.querySelector('.bewerkframe').contentDocument?.querySelector('[data-cms-strip=\"hero\"] [data-cms-field=\"intro\"]')?.innerHTML";

    $shell->script("() => { const editor = document.querySelector('[data-path=\"intro\"] [contenteditable]'); editor.innerHTML = '<p>Welkom terug</p>'; editor.dispatchEvent(new Event('input', { bubbles: true })); document.querySelector('[data-slot=\"undo\"]').click(); }");

    expect($shell->script(valueAfter("[{$intro}, document.body.dataset.geschreven ?? null]", 900)))->toBe(['<p>Welkom</p>', null]);

    $shell->assertNoJavaScriptErrors();
});

it('undoes hiding a strip', function (): void {
    $shell = openStrip($this->page, 'hero', "document.querySelector('#paneel-zichtbaar')?.checked === true");

    $shell->uncheck('#paneel-zichtbaar');

    expect($shell->script(waitUntil("! document.querySelector('.bewerkframe').contentDocument?.querySelector('[data-cms-strip=\"hero\"]') && ! document.querySelector('[data-slot=\"undo\"]').disabled")))->toBeTrue();

    $shell->click('[data-slot="undo"]');

    expect($shell->script(waitUntil("document.querySelector('.bewerkframe').contentDocument?.querySelector('[data-cms-strip=\"hero\"]') !== null && document.querySelector('#paneel-zichtbaar').checked")))->toBeTrue()
        ->and(draftOf($this->page, 'hero')['visible'] ?? null)->toBeTrue();

    $shell->assertSeeIn('[data-slot="head-position"]', 'Strook 1 van 2')
        ->assertNoJavaScriptErrors();
});

it('throws away what was typed but not saved yet', function (): void {
    $shell = openStrip($this->page, 'hero', "document.querySelector('[data-path=\"kop\"] input')?.value === 'Welkom bij de club'");

    $shell->script("() => { const input = document.querySelector('[data-path=\"kop\"] input'); input.value = 'Half getypt'; input.dispatchEvent(new Event('input', { bubbles: true })); document.querySelector('[data-slot=\"undo\"]').click(); }");

    expect($shell->script(valueAfter("[document.querySelector('[data-path=\"kop\"] input').value, document.querySelector('[data-slot=\"status\"]').textContent]", 900)))->toBe(['Welkom bij de club', ''])
        ->and(Page::query()->findOrFail($this->page->id)->draft_strips)->toBeNull();

    $shell->assertNoJavaScriptErrors();
});

it('shows which image a field holds and keeps it, also in the usage of media, when the editor saves the strip', function (): void {
    Storage::fake('public');
    $photo = Media::factory()->create(['name' => 'teamfoto', 'width' => 1600, 'height' => 1067, 'size' => 412_000]);
    $page = Page::factory()->published()->at('/teams')->withStrips([
        storedStrip('hero', ['kop' => 'Onze teams', 'foto' => $photo->id], id: 'hero'),
        storedStrip('cards', ['kop' => 'Wat we doen'], id: 'cards'),
    ])->create(['title' => 'Teams']);

    $shell = openStrip($page, 'hero', "document.querySelector('[data-path=\"kop\"] input')?.value === 'Onze teams'");

    $shell->assertSeeIn('[data-path="foto"] [data-slot="label"]', 'Foto')
        ->assertSeeIn('[data-path="foto"] [data-slot="image-name"]', 'teamfoto')
        ->assertSeeIn('[data-path="foto"] [data-slot="image-meta"]', '1600 × 1067 · 412 kB')
        ->assertSeeIn('[data-path="foto"] [data-slot="hint"]', 'Minimaal 1600 px breed.')
        ->type('[data-path="kop"] input', 'Al onze teams');

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftOf($page, 'hero')['values']['foto'] ?? null)->toBe($photo->id)
        ->and(MediaUsage::query()->onPage($page)->orderBy('version')->get(['media_id', 'version', 'strip_id', 'field'])->toArray())->toBe([
            ['media_id' => $photo->id, 'version' => 'draft', 'strip_id' => 'hero', 'field' => 'foto'],
            ['media_id' => $photo->id, 'version' => 'published', 'strip_id' => 'hero', 'field' => 'foto'],
        ]);

    $shell->assertNoJavaScriptErrors();
});

it('says how to give a word emphasis at a field with emphasis, and sums up an item without the asterisks', function (): void {
    $page = Page::factory()->published()->at('/nadruk')->withStrips([
        storedStrip('hero', ['kop' => 'Jullie dag in *vertrouwde* handen', 'label' => 'Over *ons*'], id: 'hero'),
        storedStrip('cards', ['kop' => 'Wat we doen', 'kaarten' => [['id' => KNOP_LID, 'titel' => 'Samen *trainen*']]], id: 'cards'),
    ])->create(['title' => 'Nadruk']);

    $hint = fn (string $path): string => "document.querySelector('[data-path=\"{$path}\"] > [data-slot=\"emphasis-hint\"]')";
    $describes = fn (string $path, string $input): string => "(document.querySelector('{$input}').getAttribute('aria-describedby') ?? '').split(' ').includes({$hint($path)}.id)";

    $shell = openStrip($page, 'hero', "document.querySelector('[data-path=\"kop\"] input')?.value === 'Jullie dag in *vertrouwde* handen'");

    expect($shell->script($hint('kop').'.hidden'))->toBeFalse()
        ->and($shell->script($hint('kop').'.textContent.trim()'))->toBe('Zet een woord tussen sterretjes voor nadruk, zoals *handen*.')
        ->and($shell->script($describes('kop', '[data-path="kop"] input')))->toBeTrue()
        ->and($shell->script($hint('label').'.hidden'))->toBeFalse()
        ->and($shell->script($describes('label', '[data-path="label"] input')))->toBeTrue()
        ->and($shell->script("document.querySelector('[data-path=\"kop.text\"] [data-slot=\"emphasis-hint\"]').hidden"))->toBeTrue();

    $shell->withinFrame('.bewerkframe', fn ($frame) => $frame->click('[data-strip="cards"] .tab'));

    expect($shell->script(waitUntil("document.querySelectorAll('[data-path=\"kaarten\"] li').length === 1")))->toBeTrue()
        ->and($shell->script($hint('kop').'.hidden'))->toBeTrue()
        ->and($shell->script($describes('kop', '[data-path="kop"] input')))->toBeFalse()
        ->and($shell->script("document.querySelector('[data-path=\"kaarten\"] li:nth-child(1) [data-slot=\"title\"]').textContent"))->toBe('Samen trainen');

    $shell->click('[data-path="kaarten"] li:nth-child(1) [data-slot="edit"]')
        ->assertSeeIn('[data-slot="crumb-item"]', 'Samen trainen');

    expect($shell->script($hint('kaarten.0.titel').'.hidden'))->toBeFalse()
        ->and($shell->script($describes('kaarten.0.titel', '[data-path="kaarten.0.titel"] input')))->toBeTrue();

    $shell->assertNoJavaScriptErrors();
});
