<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Storage;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    useWorkbenchSite();

    $this->page = Page::factory()->published()->at('/')->withStrips([
        storedStrip('hero', [
            'kop' => 'Welkom bij de club',
            'knoppen' => [
                ['id' => '5c1e2f3a-4b5c-4d6e-8f7a-9b0c1d2e3f4a', 'knop' => ['text' => 'Lid worden', 'link' => ['url' => '/lid-worden']]],
                ['id' => '6d2f3a4b-5c6d-4e7f-9a8b-0c1d2e3f4a5b', 'knop' => ['text' => 'Meer ontdekken', 'link' => ['url' => '#over-ons']]],
            ],
        ], id: 'hero'),
        storedStrip('cards', ['kop' => 'Wat we doen', 'kolommen' => '3', 'kaarten' => [
            ['id' => '7e3a4b5c-6d7e-4f8a-8b9c-1d2e3f4a5b6c', 'titel' => 'Trainen', 'tekst' => "Elke dinsdag\nen donderdag"],
            ['id' => '8f4b5c6d-7e8f-4a9b-9c0d-2e3f4a5b6c7d', 'titel' => 'Spelen', 'tekst' => 'Competitie'],
        ]], id: 'cards'),
    ])->create(['title' => 'Home']);

    $this->actingAs(Editor::factory()->create(), 'made-cms');
});

/**
 * A script that clicks the site in the frame at the middle of the element, as the editor does: the click lands on
 * the outline that lies over the strip.
 */
function clickOnSite(string $selector): string
{
    $quoted = json_encode($selector, JSON_THROW_ON_ERROR);

    return <<<JS
        () => {
            const site = document.querySelector('.bewerkframe').contentDocument;
            const target = site.querySelector({$quoted});
            const strip = target.closest('[data-cms-strip]').getAttribute('data-cms-strip');
            const box = target.getBoundingClientRect();
            const outline = site.querySelector('made-cms-outlines').shadowRoot.querySelector('[data-strip="' + strip + '"]');

            outline.dispatchEvent(new site.defaultView.MouseEvent('click', { bubbles: true, composed: true, detail: 1, clientX: box.left + box.width / 2, clientY: box.top + box.height / 2 }));
        }
        JS;
}

it('patches a field with data-cms-field while the editor types, without reloading the frame', function (): void {
    $shell = openStrip($this->page, 'hero', "document.querySelector('[data-path=\"kop\"] input')?.value === 'Welkom bij de club'");
    $heading = siteInFrame()."?.querySelector('[data-cms-strip=\"hero\"] h2')?.textContent";

    $shell->script(markFrame());
    $shell->type('[data-path="kop"] input', 'Samen tafeltennissen');

    // The heading follows before the draft is saved.
    expect($shell->script(waitUntil("{$heading} === 'Samen tafeltennissen' && document.querySelector('[data-slot=\"status\"]').dataset.state !== 'saved'")))->toBeTrue()
        ->and($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and($shell->script(valueAfter(frameReloaded(), 500)))->toBeFalse()
        ->and(draftOf($this->page, 'hero')['values']['kop'] ?? null)->toBe(['text' => 'Samen tafeltennissen', 'tag' => 'h2']);

    $shell->assertNoJavaScriptErrors();
});

it('patches the text and the address of a button in an item of a list', function (): void {
    $shell = openStrip($this->page, 'hero', "document.querySelectorAll('[data-path=\"knoppen\"] li').length === 2");
    $button = siteInFrame()."?.querySelector('[data-cms-items=\"knoppen\"]')?.children[0]";

    $shell->script(markFrame());
    $shell->click('[data-path="knoppen"] li:nth-child(1) [data-slot="edit"]')
        ->type('[data-path="knoppen.0.knop.text"] input', 'Word lid')
        ->click('[data-path="knoppen.0.knop.link"] .linkknop')
        ->type('[data-slot="link-picker-url"]', '/word-lid')
        ->click('[data-slot="link-picker-use"]');

    expect($shell->script(waitUntil("{$button}?.textContent === 'Word lid' && {$button}?.getAttribute('href') === '/word-lid'")))->toBeTrue();

    $shell->click('[data-slot="done"]');

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and($shell->script(valueAfter(frameReloaded(), 500)))->toBeFalse()
        ->and(draftOf($this->page, 'hero')['values']['knoppen'][0]['knop'] ?? null)->toBe(['text' => 'Word lid', 'link' => linkTo('/word-lid')]);

    $shell->assertNoJavaScriptErrors();
});

it('patches the address of a button to an article, which only the server knows', function (): void {
    Page::factory()->article(newsOverview())->published()->at('/nieuws/open-dag')->datedAt(now()->subDays(3))->create(['title' => 'Open dag', 'slug' => 'open-dag']);

    $shell = openStrip($this->page, 'hero', "document.querySelectorAll('[data-path=\"knoppen\"] li').length === 2");
    $button = siteInFrame()."?.querySelector('[data-cms-items=\"knoppen\"]')?.children[0]";

    $shell->script(markFrame());
    $shell->click('[data-path="knoppen"] li:nth-child(1) [data-slot="edit"]')
        ->click('[data-path="knoppen.0.knop.link"] .linkknop')
        ->click('[data-link-picker] [data-kind="article"]')
        ->click('[data-slot="link-picker-articles"] .linkrij')
        ->click('[data-slot="link-picker-use"]');

    expect($shell->script(waitUntil("{$button}?.getAttribute('href') === '/nieuws/open-dag'")))->toBeTrue()
        ->and($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and($shell->script(valueAfter(frameReloaded(), 500)))->toBeFalse();

    $shell->assertNoJavaScriptErrors();
});

it('patches the text of a heading in an item while the element is its level, and keeps the level', function (): void {
    $shell = openStrip($this->page, 'cards', "document.querySelectorAll('[data-path=\"kaarten\"] li').length === 2");
    $title = siteInFrame()."?.querySelectorAll('[data-cms-strip=\"cards\"] li')[1]?.querySelector('h3[data-cms-field=\"titel\"]')?.textContent";

    $shell->script(markFrame());
    $shell->click('[data-path="kaarten"] li:nth-child(2) [data-slot="edit"]')
        ->assertSeeIn('[data-path="kaarten.1.titel"] .kopveld-kop [data-slot="label"]', 'Titel')
        ->type('[data-path="kaarten.1.titel.text"] input', 'Wedstrijden');

    expect($shell->script(waitUntil("{$title} === 'Wedstrijden'")))->toBeTrue();

    $shell->click('[data-slot="done"]');

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and($shell->script(valueAfter(frameReloaded(), 500)))->toBeFalse()
        ->and(draftOf($this->page, 'cards')['values']['kaarten'][1]['titel'] ?? null)->toBe(['text' => 'Wedstrijden', 'tag' => 'h3']);

    $shell->assertNoJavaScriptErrors();
});

it('patches a long text in the form the site prints it and reloads once when that form is unknown', function (): void {
    $shell = openStrip($this->page, 'cards', "document.querySelectorAll('[data-path=\"kaarten\"] li').length === 2");
    $first = siteInFrame()."?.querySelectorAll('[data-cms-strip=\"cards\"] li')[0]?.querySelector('[data-cms-field=\"tekst\"]')";
    $second = siteInFrame()."?.querySelectorAll('[data-cms-strip=\"cards\"] li')[1]?.querySelector('[data-cms-field=\"tekst\"]')";

    $shell->script(markFrame());
    $shell->click('[data-path="kaarten"] li:nth-child(1) [data-slot="edit"]')
        ->type('[data-path="kaarten.0.tekst"] textarea', "Elke maandag\nen donderdag");

    // The view prints line breaks with nl2br, so the patch does too.
    expect($shell->script(waitUntil("{$first}?.innerHTML === 'Elke maandag<br>en donderdag'")))->toBeTrue();

    $shell->click('[data-slot="done"]');

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and($shell->script(valueAfter(frameReloaded(), 500)))->toBeFalse();

    // A text without line breaks does not tell how the site prints them: the first one reloads the frame.
    $shell->click('[data-path="kaarten"] li:nth-child(2) [data-slot="edit"]')
        ->type('[data-path="kaarten.1.tekst"] textarea', "Competitie\nop vrijdag")
        ->click('[data-slot="done"]');

    expect($shell->script(waitUntil(frameReloaded()." && {$second}?.querySelectorAll('br').length === 1")))->toBeTrue();

    $shell->assertNoJavaScriptErrors();
});

it('never takes an address the site would not render into a link, so the frame keeps its link', function (string $address): void {
    $shell = openStrip($this->page, 'hero', "document.querySelectorAll('[data-path=\"knoppen\"] li').length === 2");
    $button = siteInFrame()."?.querySelector('[data-cms-items=\"knoppen\"]')?.children[0]";

    $shell->click('[data-path="knoppen"] li:nth-child(1) [data-slot="edit"]')
        ->click('[data-path="knoppen.0.knop.link"] .linkknop')
        ->type('[data-slot="link-picker-url"]', $address);

    // Enter, not a click on "Deze link gebruiken": the button turns off once the server answers that this is no
    // destination, and Playwright then waits for it to turn on again.
    $shell->keys('[data-slot="link-picker-url"]', 'Enter');

    expect($shell->script(waitUntil("! document.querySelector('[data-slot=\"link-picker-url-error\"]').hidden")))->toBeTrue()
        ->and($shell->script("() => document.querySelector('[data-link-picker]').open"))->toBeTrue()
        ->and($shell->script(valueAfter("{$button}?.getAttribute('href')", 500)))->toBe('/lid-worden');

    $shell->assertNoJavaScriptErrors();
})->with([
    'a script' => ['javascript:alert(1)'],
    'another site without a scheme' => ['//example.org'],
]);

it('reloads the frame at the same scroll position after a change to a field without data-cms-field', function (): void {
    $page = Page::factory()->published()->atPosition(1)->at('/lang')->withStrips([
        storedStrip('hero', ['kop' => 'Bovenaan'], id: 'boven'),
        storedStrip('cards', ['kop' => 'Wat we doen', 'kolommen' => '3', 'kaarten' => [['titel' => 'Trainen'], ['titel' => 'Spelen'], ['titel' => 'Kijken']]], id: 'cards'),
        ...array_map(static fn (int $n): array => storedStrip('hero', ['kop' => 'Onderaan '.$n], id: 'onder-'.$n), range(1, 30)),
    ])->create(['title' => 'Lang']);

    $outlines = siteInFrame()."?.querySelector('made-cms-outlines')?.shadowRoot?.querySelectorAll('.omlijning')";
    $shell = visit('/made-cms/pages/'.$page->id.'/edit');

    expect($shell->script(waitUntil("{$outlines}?.length === 32")))->toBeTrue();

    $shell->withinFrame('.bewerkframe', fn ($frame) => $frame->click('[data-strip="cards"] .tab'));

    expect($shell->script(waitUntil("document.querySelector('[data-path=\"kolommen\"] select')?.value === '3'")))->toBeTrue();

    $y = $shell->script("() => { const win = document.querySelector('.bewerkframe').contentWindow; win.scrollTo(0, 200); win.voorHerladen = true; return win.scrollY; }");

    expect($y)->toBeGreaterThan(100);

    $shell->select('[data-path="kolommen"] select', '2');

    expect($shell->script(waitUntil(frameReloaded()." && {$outlines}?.length === 32 && ".siteInFrame()."?.querySelector('[data-cms-strip=\"cards\"]')?.dataset.kolommen === '2' && Math.abs(document.querySelector('.bewerkframe').contentWindow.scrollY - {$y}) < 2 && [...{$outlines}].find((outline) => outline.classList.contains('actief'))?.dataset.strip === 'cards'")))->toBeTrue();

    $shell->assertSeeIn('[data-slot="head-name"]', 'Kaarten')
        ->assertNoJavaScriptErrors();
});

it('reloads the frame when an item is added or removed', function (): void {
    $shell = openStrip($this->page, 'cards', "document.querySelectorAll('[data-path=\"kaarten\"] li').length === 2");
    $cards = siteInFrame()."?.querySelectorAll('[data-cms-strip=\"cards\"] li')";

    $shell->script(markFrame());
    $shell->click('[data-path="kaarten"] [data-slot="add"]')
        ->type('[data-path="kaarten.2.titel"] input', 'Kijken')
        ->click('[data-slot="done"]');

    expect($shell->script(waitUntil(frameReloaded()." && {$cards}?.length === 3 && {$cards}[2].querySelector('h3')?.textContent === 'Kijken'")))->toBeTrue();

    $shell->script(markFrame());
    $shell->click('[data-path="kaarten"] li:nth-child(1) [data-slot="edit"]')
        ->click('[data-slot="remove"]');

    expect($shell->script(waitUntil(frameReloaded()." && {$cards}?.length === 2 && {$cards}[0].querySelector('h3')?.textContent === 'Spelen'")))->toBeTrue();

    $shell->assertNoJavaScriptErrors();
});

it('opens the field the editor clicks on the site in the panel', function (): void {
    $shell = visit('/made-cms/pages/'.$this->page->id.'/edit');

    expect($shell->script(waitUntil(siteInFrame()."?.querySelector('made-cms-outlines')?.shadowRoot?.querySelectorAll('.omlijning').length === 2")))->toBeTrue();

    $shell->script(clickOnSite('[data-cms-strip="hero"] h2'));

    expect($shell->script(waitUntil("document.activeElement === document.querySelector('[data-path=\"kop\"] input')")))->toBeTrue();

    $shell->assertSeeIn('[data-slot="head-name"]', 'Hero');

    // A field in an item opens that item.
    $shell->script(clickOnSite('[data-cms-items="knoppen"] > :nth-child(2)'));

    expect($shell->script(waitUntil("document.activeElement === document.querySelector('[data-path=\"knoppen.1.knop.text\"] input')")))->toBeTrue();

    $shell->assertSeeIn('[data-slot="crumb-item"]', 'Meer ontdekken')
        ->assertSeeIn('[data-slot="item-position"]', 'Item 2 van 2');

    // A field at the top of the strip closes the item again.
    $shell->script(clickOnSite('[data-cms-strip="hero"] h2'));

    expect($shell->script(waitUntil("document.activeElement === document.querySelector('[data-path=\"kop\"] input')")))->toBeTrue();

    // A field of another strip chooses that strip.
    $shell->script(clickOnSite('[data-cms-strip="cards"] li:nth-child(2) h3'));

    expect($shell->script(waitUntil("document.activeElement === document.querySelector('[data-path=\"kaarten.1.titel\"] input')")))->toBeTrue();

    $shell->assertSeeIn('[data-slot="head-name"]', 'Kaarten')
        ->assertNoJavaScriptErrors();
});

/**
 * A script that sends the frame a change of the photo of the hero, as the side panel does once it chooses a file.
 *
 * @param  array<string, mixed>|null  $value
 */
function sendPhoto(?array $value, int $seq): string
{
    $detail = json_encode(['id' => 'hero', 'path' => 'foto', 'type' => 'image', 'value' => $value, 'count' => null, 'seq' => $seq], JSON_THROW_ON_ERROR);

    return "() => document.querySelector('[data-edit-shell]').dispatchEvent(new CustomEvent('made-cms:input', { detail: {$detail} }))";
}

it('patches the address and the alt text of an image without reloading the frame, and reloads for no image', function (): void {
    Storage::fake('public');
    $photo = Media::factory()->withAlt('Het oude team')->create();
    $page = Page::factory()->published()->atPosition(1)->at('/teams')->withStrips([
        storedStrip('hero', ['kop' => 'Onze teams', 'foto' => $photo->id], id: 'hero'),
        storedStrip('cards', ['kop' => 'Wat we doen'], id: 'cards'),
    ])->create(['title' => 'Teams']);
    $image = siteInFrame()."?.querySelector('[data-cms-strip=\"hero\"] img[data-cms-field=\"foto\"]')";
    $pixel = 'data:image/gif;base64,R0lGODlhAQABAAAAACw=';

    $shell = openStrip($page, 'hero', "document.querySelector('[data-path=\"kop\"] input')?.value === 'Onze teams'");

    expect($shell->script(waitUntil("{$image}?.getAttribute('alt') === 'Het oude team'")))->toBeTrue();

    $shell->script(markFrame());
    $shell->script(sendPhoto(['url' => $pixel, 'alt' => 'Het nieuwe team', 'width' => 1, 'height' => 1, 'focal' => ['x' => 0.5, 'y' => 0.5]], 1));

    expect($shell->script(waitUntil("{$image}?.getAttribute('src') === '{$pixel}' && {$image}?.getAttribute('alt') === 'Het nieuwe team'")))->toBeTrue()
        ->and($shell->script(valueAfter(frameReloaded(), 500)))->toBeFalse();

    // No image takes the element away, which only the site does: the frame reloads once the change is saved.
    $shell->script(sendPhoto(null, 2));
    $shell->script("() => document.querySelector('[data-edit-shell]').dispatchEvent(new CustomEvent('made-cms:saved', { detail: { id: 'hero', seq: 2 } }))");

    expect($shell->script(waitUntil(frameReloaded())))->toBeTrue();

    $shell->assertNoJavaScriptErrors();
});

it('patches the srcset of an image with narrower sizes without reloading the frame, and leaves its sizes to the site', function (): void {
    Storage::fake('public');
    $photo = Media::factory()->withVariants()->withAlt('Het oude team')->create();
    $page = Page::factory()->published()->atPosition(1)->at('/teams')->withStrips([
        storedStrip('hero', ['kop' => 'Onze teams', 'foto' => $photo->id], id: 'hero'),
        storedStrip('cards', ['kop' => 'Wat we doen'], id: 'cards'),
    ])->create(['title' => 'Teams']);
    $image = siteInFrame()."?.querySelector('[data-cms-strip=\"hero\"] img[data-cms-field=\"foto\"]')";
    $pixel = 'data:image/gif;base64,R0lGODlhAQABAAAAACw=';
    $small = 'data:image/gif;base64,R0lGODlhAQABAAAAACw=#480';
    $sizes = '(max-width: 720px) 100vw, 720px';

    $shell = openStrip($page, 'hero', "document.querySelector('[data-path=\"kop\"] input')?.value === 'Onze teams'");

    expect($shell->script(waitUntil("{$image}?.getAttribute('srcset')?.endsWith(' 1920w') === true && {$image}?.getAttribute('sizes') === '{$sizes}'")))->toBeTrue();

    $shell->script(markFrame());
    $shell->script(sendPhoto([
        'url' => $pixel, 'alt' => 'Het nieuwe team', 'width' => 1, 'height' => 1, 'focal' => ['x' => 0.5, 'y' => 0.5],
        'variants' => [['url' => $small, 'width' => 480, 'height' => 320]], 'srcset' => "{$small} 480w, {$pixel} 960w",
    ], 1));

    expect($shell->script(waitUntil("{$image}?.getAttribute('srcset') === '{$small} 480w, {$pixel} 960w' && {$image}?.getAttribute('src') === '{$pixel}'")))->toBeTrue()
        ->and($shell->script("() => {$image}?.getAttribute('sizes')"))->toBe($sizes)
        ->and($shell->script("() => {$image}?.getAttribute('alt')"))->toBe('Het nieuwe team');

    // A file without narrower sizes keeps the attribute, as its address alone.
    $shell->script(sendPhoto(['url' => $pixel, 'alt' => 'Het logo', 'width' => 1, 'height' => 1, 'focal' => ['x' => 0.5, 'y' => 0.5], 'variants' => [], 'srcset' => null], 2));

    expect($shell->script(waitUntil("{$image}?.getAttribute('srcset') === '{$pixel}' && {$image}?.getAttribute('alt') === 'Het logo'")))->toBeTrue()
        ->and($shell->script(valueAfter(frameReloaded(), 500)))->toBeFalse();

    $shell->assertNoJavaScriptErrors();
});

it('shows the words between asterisks of a heading with emphasis as an <em> while the editor types, without reloading the frame', function (): void {
    $shell = openStrip($this->page, 'hero', "document.querySelector('[data-path=\"kop\"] input')?.value === 'Welkom bij de club'");
    $heading = siteInFrame()."?.querySelector('[data-cms-strip=\"hero\"] h2')";

    $shell->script(markFrame());
    $shell->type('[data-path="kop"] input', 'Jullie dag in ')
        ->typeSlowly('[data-path="kop"] input', '*vertrouwde', 20);

    // An asterisk without a partner is an asterisk, until the editor types the second one.
    expect($shell->script(waitUntil("{$heading}?.innerHTML === 'Jullie dag in *vertrouwde'")))->toBeTrue();

    $shell->typeSlowly('[data-path="kop"] input', '*', 20);

    expect($shell->script(waitUntil("{$heading}?.innerHTML === 'Jullie dag in <em>vertrouwde</em>'")))->toBeTrue();

    // The <em> stays the same element while the editor types around it, so a site rendered in the browser keeps it,
    // and an empty text node (the anchor of a fragment in Vue) stays where it is.
    $shell->script('() => { const kop = '.siteInFrame().".querySelector('[data-cms-strip=\"hero\"] h2'); kop.querySelector('em').voorTypen = true; const anker = kop.ownerDocument.createTextNode(''); anker.anker = true; kop.prepend(anker); }");
    $shell->typeSlowly('[data-path="kop"] input', ' handen', 20);

    expect($shell->script(waitUntil("{$heading}?.innerHTML === 'Jullie dag in <em>vertrouwde</em> handen'")))->toBeTrue()
        ->and($shell->script("{$heading}.querySelector('em').voorTypen === true"))->toBeTrue()
        ->and($shell->script("{$heading}.firstChild.anker === true && {$heading}.firstChild.nodeValue === '' && {$heading}.childNodes.length === 4"))->toBeTrue()
        ->and($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and($shell->script(valueAfter(frameReloaded(), 500)))->toBeFalse()
        ->and(draftOf($this->page, 'hero')['values']['kop'] ?? null)->toBe(['text' => 'Jullie dag in *vertrouwde* handen', 'tag' => 'h2']);

    $shell->type('[data-path="kop"] input', 'Jullie dag in vertrouwde handen');

    expect($shell->script(waitUntil("{$heading}?.innerHTML === 'Jullie dag in vertrouwde handen'")))->toBeTrue()
        ->and($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and($shell->script(valueAfter(frameReloaded(), 500)))->toBeFalse();

    $shell->assertNoJavaScriptErrors();
});

it('shows emphasis in a text and in a heading of an item, and keeps the asterisks of a heading without emphasis as text', function (): void {
    $page = Page::factory()->published()->at('/nadruk')->withStrips([
        storedStrip('hero', ['label' => 'Over de club', 'kop' => 'Jullie dag in *vertrouwde* handen'], id: 'hero'),
        storedStrip('cards', ['kop' => 'Wat we doen', 'kaarten' => [
            ['id' => '7e3a4b5c-6d7e-4f8a-8b9c-1d2e3f4a5b6c', 'titel' => 'Trainen'],
            ['id' => '8f4b5c6d-7e8f-4a9b-9c0d-2e3f4a5b6c7d', 'titel' => 'Spelen'],
        ]], id: 'cards'),
    ])->create(['title' => 'Nadruk']);

    $shell = openStrip($page, 'hero', "document.querySelector('[data-path=\"label\"] input')?.value === 'Over de club'");
    $site = siteInFrame();

    // The site prints the emphasis itself, and the frame keeps that <em> when the editor changes the word.
    expect($shell->script("{$site}.querySelector('[data-cms-strip=\"hero\"] h2').innerHTML"))->toBe('Jullie dag in <em>vertrouwde</em> handen');

    $shell->script(markFrame());
    $shell->script("() => { {$site}.querySelector('[data-cms-strip=\"hero\"] h2 em').vanDeSite = true; }");
    $shell->type('[data-path="label"] input', 'Over *ons*')
        ->type('[data-path="kop"] input', 'Jullie dag in *goede* handen');

    expect($shell->script(waitUntil("{$site}.querySelector('[data-cms-field=\"label\"]')?.innerHTML === 'Over <em>ons</em>'")))->toBeTrue()
        ->and($shell->script(waitUntil("{$site}.querySelector('[data-cms-strip=\"hero\"] h2')?.innerHTML === 'Jullie dag in <em>goede</em> handen'")))->toBeTrue()
        ->and($shell->script("{$site}.querySelector('[data-cms-strip=\"hero\"] h2 em').vanDeSite === true"))->toBeTrue()
        ->and($shell->script(waitUntil(savedAsDraft())))->toBeTrue();

    $shell->withinFrame('.bewerkframe', fn ($frame) => $frame->click('[data-strip="cards"] .tab'));

    expect($shell->script(waitUntil("document.querySelectorAll('[data-path=\"kaarten\"] li').length === 2")))->toBeTrue();

    $shell->type('[data-path="kop"] input', 'Wat *we* doen')
        ->click('[data-path="kaarten"] li:nth-child(2) [data-slot="edit"]')
        ->type('[data-path="kaarten.1.titel.text"] input', 'Echte *wedstrijden*');

    expect($shell->script(waitUntil("{$site}.querySelectorAll('[data-cms-strip=\"cards\"] li')[1]?.querySelector('h3')?.innerHTML === 'Echte <em>wedstrijden</em>'")))->toBeTrue()
        ->and($shell->script("{$site}.querySelector('[data-cms-strip=\"cards\"] h2').innerHTML"))->toBe('Wat *we* doen');

    $shell->click('[data-slot="done"]');

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and($shell->script(valueAfter(frameReloaded(), 500)))->toBeFalse()
        ->and(draftOf($page, 'cards')['values']['kaarten'][1]['titel'] ?? null)->toBe(['text' => 'Echte *wedstrijden*', 'tag' => 'h3']);

    $shell->assertNoJavaScriptErrors();
});
