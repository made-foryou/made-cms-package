<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Storage;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\LinkUsage;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\MediaFolder;
use Made\CmsPackage\Content\Models\MediaUsage;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    useWorkbenchSite();

    $this->about = Page::factory()->published()->atPosition(1)->at('/over-ons')->create(['title' => 'Over ons']);
    $this->join = Page::factory()->published()->atPosition(2)->at('/lid-worden')->create(['title' => 'Lid worden']);
    $this->overview = newsOverview();
    $this->article = Page::factory()->article($this->overview)->published()->at('/nieuws/open-dag')->datedAt(now()->subDays(3))
        ->create(['title' => 'De *open* dag', 'slug' => 'open-dag']);
    Page::factory()->article($this->overview)->at('/nieuws/zomer')->create(['title' => 'Zomertoernooi', 'slug' => 'zomer']);

    $this->page = Page::factory()->published()->at('/')->withStrips(withDestinations([
        storedStrip('hero', ['kop' => 'Welkom bij de club', 'knoppen' => [['knop' => ['text' => 'Mail ons', 'link' => ['email' => 'info@example.org']]]]], id: 'hero'),
        storedStrip('cards', ['kop' => 'Wat we doen', 'kaarten' => [['titel' => 'Over de club', 'link' => ['page' => $this->about->id]]]], id: 'cards'),
    ]))->create(['title' => 'Home']);

    $this->actingAs(Editor::factory()->create(), 'made-cms');
});

/** The edit shell with the first card open in the panel. */
function openFirstCard(Page $page, bool $dark = false): mixed
{
    $shell = visit('/made-cms/pages/'.$page->id.'/edit');

    if ($dark) {
        $shell = $shell->inDarkMode();
    }

    expect($shell->script(waitUntil("document.querySelector('.bewerkframe').contentDocument?.querySelector('made-cms-outlines')?.shadowRoot?.querySelectorAll('.omlijning').length === 2")))->toBeTrue();

    $shell->withinFrame('.bewerkframe', fn ($frame) => $frame->click('[data-strip="cards"] .tab'));

    expect($shell->script(waitUntil("document.querySelectorAll('[data-path=\"kaarten\"] li').length === 1")))->toBeTrue();

    $shell->click('[data-path="kaarten"] li:nth-child(1) [data-slot="edit"]');

    expect($shell->script(waitUntil("document.querySelector('[data-path=\"kaarten.0.link\"] [data-slot=\"link-title\"]')?.textContent === 'Over ons'")))->toBeTrue();

    return $shell;
}

/** A JavaScript condition: the picker is open and shows a kind. */
function linkPickerShows(string $kind): string
{
    return waitUntil("document.querySelector('[data-link-picker]').open && document.querySelector('[data-link-picker] [data-kind=\"{$kind}\"]').getAttribute('aria-pressed') === 'true'");
}

it('opens on the page of the link and chooses another one with the search and the keyboard', function (): void {
    $shell = openFirstCard($this->page);

    $shell->assertSeeIn('[data-path="kaarten.0.link"] [data-slot="link-sub"]', 'Pagina · /over-ons')
        ->assertSeeIn('[data-path="kaarten.0.link"] [data-slot="link-line"]', 'Opent in hetzelfde tabblad.')
        ->click('[data-path="kaarten.0.link"] .linkknop');

    expect($shell->script(linkPickerShows('page')))->toBeTrue()
        ->and($shell->script('() => document.activeElement?.dataset.slot'))->toBe('link-picker-page-search')
        ->and($shell->script("() => document.querySelector('[data-slot=\"link-picker-pages\"] .linkrij[aria-pressed=\"true\"] [data-slot=\"link-picker-row-title\"]').textContent"))->toBe('Over ons');

    $shell->assertSeeIn('[data-slot="link-picker-for"]', 'voor Gaat naar · Kaarten')
        ->type('[data-slot="link-picker-page-search"]', 'lid');

    expect($shell->script(waitUntil("document.querySelectorAll('[data-slot=\"link-picker-pages\"] .linkrij').length === 1")))->toBeTrue();

    $shell->keys('[data-slot="link-picker-page-search"]', 'ArrowDown');
    $shell->keys('[data-slot="link-picker-pages"] .linkrij', 'Enter');

    expect($shell->script(waitUntil("document.querySelector('[data-slot=\"link-picker-name\"]').textContent === 'Lid worden'")))->toBeTrue();

    $shell->click('[data-slot="link-picker-use"]');

    expect($shell->script(waitUntil("! document.querySelector('[data-link-picker]').open && document.activeElement?.classList.contains('linkknop')")))->toBeTrue()
        ->and($shell->script(waitUntil("document.querySelector('[data-path=\"kaarten.0.link\"] [data-slot=\"link-title\"]').textContent === 'Lid worden'")))->toBeTrue();

    $shell->click('[data-slot="done"]');

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftOf($this->page, 'cards')['values']['kaarten'][0]['link'] ?? null)->toBe(['link' => Link::query()->where('page_id', $this->join->id)->sole()->id]);

    $shell->assertNoJavaScriptErrors();
});

it('chooses an article, the newest first and a draft without a date last', function (): void {
    $shell = openFirstCard($this->page);

    $shell->click('[data-path="kaarten.0.link"] .linkknop')
        ->click('[data-link-picker] [data-kind="article"]');

    expect($shell->script(linkPickerShows('article')))->toBeTrue()
        ->and($shell->script(waitUntil("document.querySelectorAll('[data-slot=\"link-picker-articles\"] .linkrij').length === 2")))->toBeTrue()
        ->and($shell->script("() => [...document.querySelectorAll('[data-slot=\"link-picker-articles\"] .linkrij')].map((row) => [row.querySelector('[data-slot=\"link-picker-row-title\"]').textContent, row.querySelector('[data-slot=\"link-picker-row-pill\"]').hidden ? '' : row.querySelector('[data-slot=\"link-picker-row-pill\"]').textContent])"))
        ->toBe([['De open dag', ''], ['Zomertoernooi', 'Concept']]);

    $shell->type('[data-slot="link-picker-article-search"]', 'open');

    expect($shell->script(waitUntil("document.querySelectorAll('[data-slot=\"link-picker-articles\"] .linkrij').length === 1")))->toBeTrue();

    $shell->click('[data-slot="link-picker-articles"] .linkrij')
        ->click('[data-slot="link-picker-use"]');

    expect($shell->script(waitUntil("document.querySelector('[data-path=\"kaarten.0.link\"] [data-slot=\"link-sub\"]').textContent === 'Bericht · /nieuws/open-dag'")))->toBeTrue();

    $shell->assertSeeIn('[data-path="kaarten.0.link"] [data-slot="link-title"]', 'De open dag')
        ->click('[data-slot="done"]');

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftOf($this->page, 'cards')['values']['kaarten'][0]['link'] ?? null)->toBe(['link' => Link::query()->where('page_id', $this->article->id)->sole()->id]);

    $shell->assertNoJavaScriptErrors();
});

it('chooses a strip on a page, with the arrows from pill to pill, and goes back to its top for another page', function (): void {
    $this->join->update(['strips' => [storedStrip('hero', ['kop' => 'Lid worden'], id: 'a'), storedStrip('cards', ['kop' => 'Contributie'], id: 'b')]]);
    $pills = "() => [...document.querySelectorAll('[data-slot=\"link-picker-strip-list\"] [data-strip]')].map((pill) => [pill.textContent.trim(), pill.getAttribute('aria-pressed')])";
    $choosePage = fn (string $title): string => "() => [...document.querySelectorAll('[data-slot=\"link-picker-pages\"] .linkrij')].find((row) => row.querySelector('[data-slot=\"link-picker-row-title\"]').textContent === '{$title}').click()";
    $shell = openFirstCard($this->page);

    $shell->click('[data-path="kaarten.0.link"] .linkknop');

    // Over ons has no strips, so there is no place to choose on it.
    expect($shell->script(linkPickerShows('page')))->toBeTrue()
        ->and($shell->script(waitUntil("document.querySelector('[data-slot=\"link-picker-name\"]').textContent === 'Over ons'")))->toBeTrue()
        ->and($shell->script("() => document.querySelector('[data-slot=\"link-picker-strips\"]').hidden"))->toBeTrue();

    $shell->script($choosePage('Lid worden'));

    expect($shell->script(waitUntil("! document.querySelector('[data-slot=\"link-picker-strips\"]').hidden")))->toBeTrue()
        ->and($shell->script("() => document.querySelector('[data-slot=\"link-picker-strips-title\"]').textContent"))->toBe('Naar een plek op Lid worden')
        ->and($shell->script($pills))->toBe([['Bovenaan de pagina', 'true'], ['Hero', 'false'], ['Kaarten', 'false']]);

    $shell->click('[data-slot="link-picker-strip-list"] [data-strip="b"]');

    expect($shell->script(waitUntil("document.querySelector('[data-slot=\"link-picker-name\"]').textContent === 'Lid worden › Kaarten'")))->toBeTrue()
        ->and($shell->script("() => document.querySelector('[data-slot=\"link-picker-sub\"]').textContent"))->toBe('Strook op een pagina · /lid-worden#cards · Opent in hetzelfde tabblad.')
        ->and($shell->script("() => [...document.querySelectorAll('[data-slot=\"link-picker-icon\"] [data-icon]')].filter((icon) => ! icon.hasAttribute('hidden')).map((icon) => icon.dataset.icon)"))->toBe(['strip'])
        ->and($shell->script($pills))->toBe([['Bovenaan de pagina', 'false'], ['Hero', 'false'], ['Kaarten', 'true']])
        ->and($shell->script('() => document.activeElement?.dataset.strip'))->toBe('b');

    // The arrows move the focus from pill to pill without choosing; the group is one tab stop.
    $shell->keys('[data-slot="link-picker-strip-list"] [data-strip="b"]', 'ArrowLeft');

    expect($shell->script('() => document.activeElement?.dataset.strip'))->toBe('a')
        ->and($shell->script("() => [...document.querySelectorAll('[data-slot=\"link-picker-strip-list\"] [data-strip]')].map((pill) => pill.tabIndex)"))->toBe([-1, 0, -1]);

    $shell->keys('[data-slot="link-picker-strip-list"] [data-strip="a"]', 'Home');

    expect($shell->script('() => document.activeElement?.dataset.strip'))->toBe('')
        ->and($shell->script($pills))->toBe([['Bovenaan de pagina', 'false'], ['Hero', 'false'], ['Kaarten', 'true']]);

    $shell->click('[data-slot="link-picker-use"]');

    expect($shell->script(waitUntil("document.querySelector('[data-path=\"kaarten.0.link\"] [data-slot=\"link-title\"]').textContent === 'Lid worden › Kaarten'")))->toBeTrue();

    $shell->assertSeeIn('[data-path="kaarten.0.link"] [data-slot="link-sub"]', 'Strook op een pagina · /lid-worden#cards')
        ->click('[data-slot="done"]');

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftOf($this->page, 'cards')['values']['kaarten'][0]['link'] ?? null)->toBe(['link' => Link::query()->where('page_id', $this->join->id)->where('strip_id', 'b')->sole()->id]);

    // It opens on the strip; another page starts at its top, and so does the first one chosen again.
    $shell->click('[data-path="kaarten"] li:nth-child(1) [data-slot="edit"]');
    $shell->click('[data-path="kaarten.0.link"] .linkknop');

    expect($shell->script(linkPickerShows('page')))->toBeTrue()
        ->and($shell->script(waitUntil("document.querySelector('[data-slot=\"link-picker-strip-list\"] [data-strip=\"b\"]')?.getAttribute('aria-pressed') === 'true'")))->toBeTrue();

    $shell->script($choosePage('Over ons'));

    expect($shell->script(waitUntil("document.querySelector('[data-slot=\"link-picker-name\"]').textContent === 'Over ons' && document.querySelector('[data-slot=\"link-picker-strips\"]').hidden")))->toBeTrue();

    $shell->script($choosePage('Lid worden'));

    expect($shell->script(waitUntil("document.querySelector('[data-slot=\"link-picker-name\"]').textContent === 'Lid worden'")))->toBeTrue()
        ->and($shell->script($pills))->toBe([['Bovenaan de pagina', 'true'], ['Hero', 'false'], ['Kaarten', 'false']]);

    $shell->assertNoJavaScriptErrors();
});

it('shows where an address stands already and keeps a choice that differs from the default for this place only', function (): void {
    $link = linkTo('https://www.example.org/standen');
    $competition = Page::factory()->published()->atPosition(3)->at('/competitie')->create(['title' => 'Competitie']);
    LinkUsage::factory()->create(['link_id' => $link['link'], 'page_id' => $competition->id, 'strip_id' => 's1', 'text' => 'Standen bij de bond']);

    $shell = openFirstCard($this->page);

    $shell->click('[data-path="kaarten.0.link"] .linkknop')
        ->click('[data-link-picker] [data-kind="address"]')
        ->type('[data-slot="link-picker-url"]', 'https://www.example.org/standen');

    expect($shell->script(waitUntil("! document.querySelector('[data-slot=\"link-picker-elsewhere\"]').hidden")))->toBeTrue();

    $shell->assertSeeIn('[data-slot="link-picker-elsewhere-title"]', 'Deze bestemming staat ook op 1 andere pagina')
        ->assertSeeIn('[data-slot="link-picker-places"]', 'Competitie')
        ->assertSeeIn('[data-slot="link-picker-places"]', 'Standen bij de bond')
        ->assertSeeIn('[data-slot="link-picker-chip"]', 'Volgt de standaard');

    expect($shell->script("() => document.querySelector('[data-switch=\"new_tab\"]').getAttribute('aria-checked')"))->toBe('true')
        ->and($shell->script("() => document.querySelector('[data-slot=\"link-picker-back\"]').hidden"))->toBeTrue();

    $shell->click('[data-switch="new_tab"]');

    expect($shell->script(waitUntil("document.querySelector('[data-slot=\"link-picker-chip\"]').textContent.startsWith('Wijkt af')")))->toBeTrue();

    // Back to the default takes the choice away and puts the focus on the first switch.
    $shell->click('[data-slot="link-picker-back"]');

    expect($shell->script(waitUntil("document.querySelector('[data-switch=\"new_tab\"]').getAttribute('aria-checked') === 'true'")))->toBeTrue()
        ->and($shell->script('() => document.activeElement?.dataset.switch'))->toBe('new_tab');

    $shell->click('[data-switch="nofollow"]')
        ->click('[data-slot="link-picker-use"]');

    expect($shell->script(waitUntil("document.querySelector('[data-path=\"kaarten.0.link\"] [data-slot=\"link-line\"]').textContent === 'Opent in een nieuw tabblad. Wijkt af van de standaard.'")))->toBeTrue();

    $shell->click('[data-slot="done"]');

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftOf($this->page, 'cards')['values']['kaarten'][0]['link'] ?? null)->toBe(['link' => $link['link'], 'rel' => ['nofollow']]);

    $shell->assertNoJavaScriptErrors();
});

it('leads to the destination in Links beside a half-made choice, says an address is changed there once, and leads to its default only while the place follows it', function (): void {
    $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms');
    $link = linkTo('https://www.example.org/standen');
    $competition = Page::factory()->published()->atPosition(3)->at('/competitie')->create(['title' => 'Competitie']);
    LinkUsage::factory()->create(['link_id' => $link['link'], 'page_id' => $competition->id, 'strip_id' => 's1', 'text' => 'Standen bij de bond']);

    $shell = openFirstCard($this->page);

    $shell->click('[data-path="kaarten.0.link"] .linkknop')
        ->click('[data-link-picker] [data-kind="address"]')
        ->type('[data-slot="link-picker-url"]', 'https://www.example.org/standen');

    $hidden = "() => ['links', 'links-default', 'links-once'].map((slot) => document.querySelector(`[data-slot=\"link-picker-\${slot}\"]`).hidden)";

    expect($shell->script(waitUntil("! document.querySelector('[data-slot=\"link-picker-links\"]').hidden")))->toBeTrue()
        ->and($shell->script($hidden))->toBe([false, false, false])
        ->and($shell->script("() => document.querySelector('[data-slot=\"link-picker-links-once\"]').textContent.trim()"))->toBe('Verandert het adres ooit, dan pas je het één keer aan in Links.')
        ->and($shell->script("() => document.querySelector('[data-slot=\"link-picker-links\"]').getAttribute('href')"))->toContain('link='.$link['link'])
        ->and($shell->script("() => document.querySelector('[data-slot=\"link-picker-links\"]').target"))->toBe('_blank');

    $shell->click('[data-switch="nofollow"]');

    expect($shell->script(waitUntil("document.querySelector('[data-slot=\"link-picker-links-default\"]').hidden")))->toBeTrue()
        ->and($shell->script($hidden))->toBe([false, true, false]);

    // An address the site does not link to yet has nothing to show in Links.
    $shell->clear('[data-slot="link-picker-url"]')->type('[data-slot="link-picker-url"]', 'https://www.example.org/nieuw');

    expect($shell->script(waitUntil("document.querySelector('[data-slot=\"link-picker-links\"]').hidden")))->toBeTrue()
        ->and($shell->script($hidden))->toBe([true, true, true]);

    $shell->assertNoJavaScriptErrors();
});

it('chooses an e-mail address with a subject and a phone number', function (): void {
    $shell = openFirstCard($this->page);

    $shell->click('[data-path="kaarten.0.link"] .linkknop')
        ->click('[data-link-picker] [data-kind="email"]')
        ->type('[data-slot="link-picker-email"]', 'bestuur@example.org')
        ->type('[data-slot="link-picker-subject"]', 'Een vraag');

    expect($shell->script(waitUntil("document.querySelector('[data-slot=\"link-picker-name\"]').textContent === 'bestuur@example.org'")))->toBeTrue();

    $shell->click('[data-slot="link-picker-use"]');

    expect($shell->script(waitUntil("document.querySelector('[data-path=\"kaarten.0.link\"] [data-slot=\"link-line\"]').textContent === 'Opent het e-mailprogramma van de bezoeker.'")))->toBeTrue();

    $shell->click('[data-path="kaarten.0.link"] .linkknop');

    expect($shell->script(linkPickerShows('email')))->toBeTrue()
        ->and($shell->script("() => document.querySelector('[data-slot=\"link-picker-subject\"]').value"))->toBe('Een vraag');

    $shell->click('[data-link-picker] [data-kind="phone"]')
        ->type('[data-slot="link-picker-tel"]', '+31 10 123 45 67');

    expect($shell->script(waitUntil("document.querySelector('[data-slot=\"link-picker-use\"]').getAttribute('aria-disabled') === 'false'")))->toBeTrue();

    $shell->click('[data-slot="link-picker-use"]');

    expect($shell->script(waitUntil("document.querySelector('[data-path=\"kaarten.0.link\"] [data-slot=\"link-line\"]').textContent === 'Belt het nummer op een telefoon.'")))->toBeTrue();

    $shell->click('[data-slot="done"]');

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(Link::query()->findOrFail(draftOf($this->page, 'cards')['values']['kaarten'][0]['link']['link'] ?? null)->phone)->toBe('+31101234567');

    $shell->assertNoJavaScriptErrors();
});

it('closes with Escape without a choice and takes a link away with its cross', function (): void {
    $shell = openFirstCard($this->page);

    $shell->click('[data-path="kaarten.0.link"] .linkknop')
        ->click('[data-link-picker] [data-kind="address"]')
        ->type('[data-slot="link-picker-url"]', 'https://www.example.org')
        ->keys('[data-slot="link-picker-url"]', 'Escape');

    expect($shell->script(waitUntil("! document.querySelector('[data-link-picker]').open && document.activeElement?.classList.contains('linkknop')")))->toBeTrue()
        ->and($shell->script("() => document.querySelector('[data-path=\"kaarten.0.link\"] [data-slot=\"link-title\"]').textContent"))->toBe('Over ons');

    $shell->assertAttribute('[data-path="kaarten.0.link"] [data-slot="link-clear"]', 'aria-label', 'Gaat naar weghalen')
        ->click('[data-path="kaarten.0.link"] [data-slot="link-clear"]');

    expect($shell->script(waitUntil("document.querySelector('[data-path=\"kaarten.0.link\"] [data-slot=\"link-title\"]').textContent === 'Nog geen bestemming'")))->toBeTrue()
        ->and($shell->script("() => document.querySelector('[data-path=\"kaarten.0.link\"] [data-slot=\"link-change\"]').textContent"))->toBe('Kiezen')
        ->and($shell->script("() => document.querySelector('[data-path=\"kaarten.0.link\"] [data-slot=\"link-clear\"]').hidden"))->toBeTrue()
        ->and($shell->script('() => document.activeElement?.classList.contains(\'linkknop\')'))->toBeTrue();

    $shell->click('[data-slot="done"]');

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftOf($this->page, 'cards')['values']['kaarten'][0]['titel']['text'] ?? null)->toBe('Over de club')
        ->and(draftOf($this->page, 'cards')['values']['kaarten'][0]['link'] ?? null)->toBeNull();

    $shell->assertNoJavaScriptErrors();
});

it('opens the link of a button on its kind, below its text', function (): void {
    $shell = openStrip($this->page, 'hero', "document.querySelectorAll('[data-path=\"knoppen\"] li').length === 1");

    $shell->click('[data-path="knoppen"] li:nth-child(1) [data-slot="edit"]');

    expect($shell->script(waitUntil("document.querySelector('[data-path=\"knoppen.0.knop.link\"] [data-slot=\"link-title\"]')?.textContent === 'info@example.org'")))->toBeTrue()
        ->and($shell->script("() => document.querySelector('[data-path=\"knoppen.0.knop.link\"]').getBoundingClientRect().top > document.querySelector('[data-path=\"knoppen.0.knop.text\"]').getBoundingClientRect().bottom"))->toBeTrue();

    $shell->click('[data-path="knoppen.0.knop.link"] .linkknop');

    expect($shell->script(linkPickerShows('email')))->toBeTrue();

    $shell->assertSeeIn('[data-slot="link-picker-for"]', 'voor Knop › Gaat naar')
        ->assertNoJavaScriptErrors();
});

it('chooses a document of Media, the newest first, found by its name, which opens in a new tab', function (): void {
    $folder = MediaFolder::factory()->create(['name' => 'Documenten']);
    $rules = Media::factory()->document()->in($folder)->create(['name' => 'reglement', 'path' => 'media/a/reglement.pdf', 'size' => 140_000, 'created_at' => now()->subDays(2)]);
    Media::factory()->document()->create(['name' => 'jaarverslag', 'path' => 'media/b/jaarverslag.pdf', 'size' => 2_400_000, 'created_at' => now()->subDay()]);
    Media::factory()->create(['name' => 'teamfoto']);

    $shell = openFirstCard($this->page);

    $shell->click('[data-path="kaarten.0.link"] .linkknop')
        ->click('[data-link-picker] [data-kind="file"]');

    expect($shell->script(linkPickerShows('file')))->toBeTrue()
        ->and($shell->script(waitUntil("document.activeElement?.dataset.slot === 'link-picker-file-search'")))->toBeTrue()
        ->and($shell->script(waitUntil("document.querySelectorAll('[data-slot=\"link-picker-files\"] .linkrij').length === 2")))->toBeTrue()
        ->and($shell->script("() => [...document.querySelectorAll('[data-slot=\"link-picker-files\"] .linkrij')].map((row) => [row.querySelector('[data-slot=\"link-picker-file-name\"]').textContent, row.querySelector('[data-slot=\"link-picker-file-meta\"]').textContent])"))
        ->toBe([['jaarverslag.pdf', 'pdf · 2,4 MB'], ['reglement.pdf', 'pdf · 140 kB · map Documenten']]);

    $shell->assertSee('vervang je het in Media, dan verandert het hier mee')
        ->type('[data-slot="link-picker-file-search"]', 'regl');

    expect($shell->script(waitUntil("document.querySelectorAll('[data-slot=\"link-picker-files\"] .linkrij').length === 1")))->toBeTrue();

    $shell->keys('[data-slot="link-picker-file-search"]', 'ArrowDown');
    $shell->keys('[data-slot="link-picker-files"] .linkrij', 'Enter');

    expect($shell->script(waitUntil("document.querySelector('[data-slot=\"link-picker-name\"]').textContent === 'reglement.pdf'")))->toBeTrue()
        ->and($shell->script("() => document.querySelector('[data-slot=\"link-picker-files\"] .linkrij').getAttribute('aria-pressed')"))->toBe('true')
        // Only the new tab is a choice for this place: a file takes no rel.
        ->and($shell->script("() => [...document.querySelectorAll('[data-link-picker] [data-option]')].filter((option) => ! option.hidden).map((option) => option.dataset.option)"))->toBe(['new_tab'])
        ->and($shell->script("() => document.querySelector('[data-switch=\"new_tab\"]').getAttribute('aria-checked')"))->toBe('true');

    $shell->assertSeeIn('[data-slot="link-picker-sub"]', 'Bestand uit Media · pdf · 140 kB · map Documenten')
        ->click('[data-slot="link-picker-use"]');

    expect($shell->script(waitUntil("document.querySelector('[data-path=\"kaarten.0.link\"] [data-slot=\"link-title\"]').textContent === 'reglement.pdf'")))->toBeTrue();

    $shell->assertSeeIn('[data-path="kaarten.0.link"] [data-slot="link-line"]', 'Opent in een nieuw tabblad.')
        ->click('[data-slot="done"]');

    $link = Link::query()->where('media_id', $rules->id)->sole();

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftOf($this->page, 'cards')['values']['kaarten'][0]['link'] ?? null)->toBe(['link' => $link->id])
        // The document is used on the page from now on, so Media keeps it.
        ->and(MediaUsage::query()->where('media_id', $rules->id)->where('page_id', $this->page->id)->exists())->toBeTrue()
        ->and($shell->script(waitUntil("document.querySelector('.bewerkframe').contentDocument?.querySelector('[data-cms-strip=\"cards\"] a[href$=\"/made-cms/file/".$rules->ulid."/reglement\"]') !== null")))->toBeTrue();

    $shell->assertNoJavaScriptErrors();
});

it('uploads a document in the picker into the folder opened last and chooses it at once', function (): void {
    Storage::fake('public');
    $shell = openFirstCard($this->page);

    $shell->click('[data-path="kaarten.0.link"] .linkknop')
        ->click('[data-link-picker] [data-kind="file"]');

    expect($shell->script(linkPickerShows('file')))->toBeTrue()
        ->and($shell->script(waitUntil("document.querySelector('[data-slot=\"link-picker-files-status\"]').textContent === 'Er staan nog geen documenten in Media. Upload er een.'")))->toBeTrue()
        ->and($shell->script("() => document.querySelector('[data-slot=\"link-picker-upload\"]').hidden"))->toBeTrue();

    $shell->assertAttribute('[data-slot="link-picker-file-upload"]', 'aria-expanded', 'false')
        ->click('[data-slot="link-picker-file-upload"]');

    expect($shell->script(waitUntil("! document.querySelector('[data-slot=\"link-picker-upload\"]').hidden && document.activeElement?.dataset.slot === 'upload-choose'")))->toBeTrue();

    $shell->assertAttribute('[data-slot="link-picker-file-upload"]', 'aria-expanded', 'true')
        ->assertSeeIn('[data-link-picker] [data-slot="upload-title"]', 'Sleep je document hierheen')
        ->attach('[data-link-picker] [data-slot="upload-input"]', mediaFixture('wedstrijdschema.pdf', 'Inschrijfformulier.pdf'));

    expect($shell->script(waitUntil("document.querySelector('[data-slot=\"link-picker-name\"]').textContent === 'inschrijfformulier.pdf'")))->toBeTrue()
        ->and($shell->script(waitUntil("document.querySelector('[data-slot=\"link-picker-files\"] .linkrij[aria-pressed=\"true\"] [data-slot=\"link-picker-file-name\"]')?.textContent === 'inschrijfformulier.pdf'")))->toBeTrue();

    $media = Media::query()->where('name', 'inschrijfformulier')->sole();

    $shell->type('[data-link-picker] [data-slot="upload-row-alt-input"]', 'Inschrijfformulier 2026')
        ->click('[data-slot="link-picker-use"]');

    expect($shell->script(waitUntil("! document.querySelector('[data-link-picker]').open && document.querySelector('[data-path=\"kaarten.0.link\"] [data-slot=\"link-title\"]').textContent === 'inschrijfformulier.pdf'")))->toBeTrue()
        // The picker stores the description that was typed before it closes, and leaves its upload field at rest.
        ->and($media->refresh()->alt)->toBe('Inschrijfformulier 2026')
        ->and($shell->script("() => document.querySelector('[data-link-picker] [data-upload]').dataset.moment"))->toBe('rest');

    // Opened again, the picker shows the document chosen and the list, the upload field folded away.
    $shell->click('[data-path="kaarten.0.link"] .linkknop');

    expect($shell->script(linkPickerShows('file')))->toBeTrue()
        ->and($shell->script(waitUntil("document.querySelector('[data-slot=\"link-picker-files\"] .linkrij[aria-pressed=\"true\"] [data-slot=\"link-picker-file-name\"]')?.textContent === 'inschrijfformulier.pdf'")))->toBeTrue()
        ->and($shell->script("() => document.querySelector('[data-slot=\"link-picker-upload\"]').hidden"))->toBeTrue();

    $shell->assertAttribute('[data-slot="link-picker-file-upload"]', 'aria-expanded', 'false')
        ->keys('[data-slot="link-picker-file-search"]', 'Escape');

    expect($shell->script(waitUntil("! document.querySelector('[data-link-picker]').open")))->toBeTrue();

    $shell->click('[data-slot="done"]');

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftOf($this->page, 'cards')['values']['kaarten'][0]['link'] ?? null)->toBe(['link' => Link::query()->where('media_id', $media->id)->sole()->id]);

    $shell->assertNoJavaScriptErrors();
});

it('shows the picker in the dark theme', function (): void {
    $shell = openFirstCard($this->page, dark: true);

    $shell->click('[data-path="kaarten.0.link"] .linkknop');

    expect($shell->script(linkPickerShows('page')))->toBeTrue()
        ->and($shell->script("() => getComputedStyle(document.querySelector('[data-link-picker]')).colorScheme"))->toBe('dark')
        ->and($shell->script("() => getComputedStyle(document.querySelector('[data-link-picker]')).backgroundColor !== getComputedStyle(document.querySelector('[data-link-picker] .linkrij[aria-pressed=\"true\"]')).backgroundColor"))->toBeTrue();

    $shell->assertNoJavaScriptErrors();
});
