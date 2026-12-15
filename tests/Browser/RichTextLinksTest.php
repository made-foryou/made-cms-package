<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\Page;

const TEXT_EDITOR = '[data-path="tekst"] [contenteditable]';
const LINK_LINE = '[data-path="tekst"] [data-slot="link"]';

beforeEach(function (): void {
    useWorkbenchSite();

    $this->about = Page::factory()->published()->atPosition(1)->at('/over-ons')->create(['title' => 'Over ons']);
    $this->join = Page::factory()->published()->atPosition(2)->at('/lid-worden')->create(['title' => 'Lid worden']);
    $this->draft = Page::factory()->atPosition(3)->at('/zomerkamp')->create(['title' => 'Zomerkamp']);
    $this->article = Page::factory()->article(newsOverview())->published()->at('/nieuws/open-dag')->datedAt(now()->subDays(3))
        ->create(['title' => 'De *open* dag', 'slug' => 'open-dag']);
    $this->actingAs(Editor::factory()->create(), 'made-cms');
});

/** A published home page with the strip Tekst, its links stored as destinations. */
function pageWithText(string $html): Page
{
    return Page::factory()->published()->at('/')->withStrips(withDestinations([
        storedStrip('hero', ['kop' => 'Welkom bij de club'], id: 'hero'),
        storedStrip('tekst', ['kop' => 'Trainen', 'tekst' => $html], id: 'tekst'),
    ]))->create(['title' => 'Home']);
}

/** The edit shell with the strip Tekst chosen. */
function textShell(Page $page, string $words = 'Kom langs.'): mixed
{
    return openStrip($page, 'tekst', "document.querySelector('".TEXT_EDITOR."')?.textContent.includes(".json_encode($words, JSON_THROW_ON_ERROR).')');
}

/**
 * A script that selects words in the text of the strip Tekst, or puts the caret at their end, as an editor does with
 * the mouse.
 */
function selectWords(string $words, bool $caret = false): string
{
    $quoted = json_encode($words, JSON_THROW_ON_ERROR);
    $start = $caret ? 'at + words.length' : 'at';
    $editor = TEXT_EDITOR;

    return <<<JS
        () => {
            const words = {$quoted};
            const editor = document.querySelector('{$editor}');
            const walker = document.createTreeWalker(editor, NodeFilter.SHOW_TEXT);
            while (walker.nextNode() && ! walker.currentNode.data.includes(words));
            const at = walker.currentNode.data.indexOf(words);
            editor.focus();
            getSelection().setBaseAndExtent(walker.currentNode, {$start}, walker.currentNode, at + words.length);
            editor.dispatchEvent(new MouseEvent('mouseup', { bubbles: true }));
        }
        JS;
}

/** A JavaScript expression: what the line of a link says, or null while it is hidden. */
function linkLine(): string
{
    $line = LINK_LINE;

    return "(() => { const line = document.querySelector('{$line}'); return line.hidden ? null : [line.querySelector('[data-slot=\"link-title\"]').textContent, line.querySelector('[data-slot=\"link-sub\"]').textContent]; })()";
}

/** A condition: the line of a link says this. */
function linkLineSays(string $title, string $sub): string
{
    return waitUntil('JSON.stringify('.linkLine().') === '.json_encode(json_encode([$title, $sub], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), JSON_THROW_ON_ERROR));
}

/** Chooses a page of the site in the open picker and uses it. */
function useLinkToPage(mixed $shell, string $title): void
{
    $shell->type('[data-slot="link-picker-page-search"]', $title);

    expect($shell->script(waitUntil("document.querySelectorAll('[data-slot=\"link-picker-pages\"] .linkrij').length === 1")))->toBeTrue();

    $shell->click('[data-slot="link-picker-pages"] .linkrij');

    expect($shell->script(waitUntil("document.querySelector('[data-slot=\"link-picker-name\"]').textContent === ".json_encode($title, JSON_THROW_ON_ERROR))))->toBeTrue();

    $shell->click('[data-slot="link-picker-use"]');

    expect($shell->script(waitUntil("! document.querySelector('[data-link-picker]').open")))->toBeTrue();
}

/** A JavaScript expression: the text of the strip Tekst as the site in the frame shows it. */
function textOnSite(): string
{
    return siteInFrame()."?.querySelector('[data-cms-strip=\"tekst\"] [data-cms-field=\"tekst\"]')?.innerHTML";
}

/** The stored text of the strip Tekst in the draft. */
function draftText(Page $page): ?string
{
    return draftOf($page, 'tekst')['values']['tekst'] ?? null;
}

it('links the selected words to a page, says where the link goes and shows it on the site at once', function (): void {
    $page = pageWithText('<p>Kom langs. Word nu lid.</p>');
    $shell = textShell($page);

    expect($shell->script('() => '.linkLine()))->toBeNull();

    $shell->script(markFrame());
    $shell->script(selectWords('lid'));
    $shell->click('[data-path="tekst"] [data-command="link"]');

    expect($shell->script(waitUntil("document.querySelector('[data-link-picker]').open && document.querySelector('[data-link-picker] [data-kind=\"page\"]').getAttribute('aria-pressed') === 'true'")))->toBeTrue();

    $shell->assertSeeIn('[data-slot="link-picker-for"]', 'voor Tekst · Tekst');
    useLinkToPage($shell, 'Lid worden');

    expect($shell->script(linkLineSays('Lid worden', 'Pagina · /lid-worden · Opent in hetzelfde tabblad.')))->toBeTrue()
        ->and($shell->script("() => document.querySelector('[data-path=\"tekst\"] [data-command=\"link\"]').getAttribute('aria-pressed')"))->toBe('true')
        // The editor is back in the text, with the linked words selected.
        ->and($shell->script("() => document.activeElement === document.querySelector('".TEXT_EDITOR."') && getSelection().toString() === 'lid'"))->toBeTrue()
        ->and($shell->script(waitUntil(textOnSite()." === '<p>Kom langs. Word nu <a href=\"/lid-worden\">lid</a>.</p>'")))->toBeTrue()
        ->and($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and($shell->script(valueAfter(frameReloaded(), 500)))->toBeFalse()
        ->and(draftText($page))->toBe('<p>Kom langs. Word nu <a data-cms-link="'.Link::query()->where('page_id', $this->join->id)->sole()->id.'">lid</a>.</p>');

    $shell->assertNoJavaScriptErrors();
});

it('links the selected words to a strip on a page, which the site opens at its anchor', function (): void {
    $this->join->update(['strips' => [storedStrip('hero', ['kop' => 'Lid worden'], id: 'a'), storedStrip('cards', ['kop' => 'Contributie'], id: 'b')]]);
    $page = pageWithText('<p>Kom langs. Word nu lid.</p>');
    $shell = textShell($page);

    $shell->script(markFrame());
    $shell->script(selectWords('lid'));
    $shell->click('[data-path="tekst"] [data-command="link"]')
        ->type('[data-slot="link-picker-page-search"]', 'Lid worden');

    expect($shell->script(waitUntil("document.querySelectorAll('[data-slot=\"link-picker-pages\"] .linkrij').length === 1")))->toBeTrue();

    $shell->click('[data-slot="link-picker-pages"] .linkrij');

    expect($shell->script(waitUntil("document.querySelector('[data-slot=\"link-picker-strip-list\"] [data-strip=\"b\"]') !== null")))->toBeTrue();

    $shell->click('[data-slot="link-picker-strip-list"] [data-strip="b"]');

    expect($shell->script(waitUntil("document.querySelector('[data-slot=\"link-picker-name\"]').textContent === 'Lid worden › Kaarten'")))->toBeTrue();

    $shell->click('[data-slot="link-picker-use"]');

    expect($shell->script(linkLineSays('Lid worden › Kaarten', 'Strook op een pagina · /lid-worden#cards · Opent in hetzelfde tabblad.')))->toBeTrue()
        ->and($shell->script(waitUntil(textOnSite()." === '<p>Kom langs. Word nu <a href=\"/lid-worden#cards\">lid</a>.</p>'")))->toBeTrue()
        ->and($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftText($page))->toBe('<p>Kom langs. Word nu <a data-cms-link="'.Link::query()->where('page_id', $this->join->id)->where('strip_id', 'b')->sole()->id.'">lid</a>.</p>');

    $shell->assertNoJavaScriptErrors();
});

it('puts the title of the destination in the text when nothing is selected, also of an article', function (): void {
    $page = pageWithText('<p>Kom langs. Lees ook </p>');
    $shell = textShell($page);

    $shell->script(markFrame());
    $shell->script(selectWords('ook', caret: true));
    $shell->keys(TEXT_EDITOR, 'Space');
    $shell->click('[data-path="tekst"] [data-command="link"]')
        ->click('[data-link-picker] [data-kind="article"]');

    expect($shell->script(waitUntil("document.querySelectorAll('[data-slot=\"link-picker-articles\"] .linkrij').length === 1")))->toBeTrue();

    $shell->click('[data-slot="link-picker-articles"] .linkrij')
        ->click('[data-slot="link-picker-use"]');

    expect($shell->script(linkLineSays('De open dag', 'Bericht · /nieuws/open-dag · Opent in hetzelfde tabblad.')))->toBeTrue()
        ->and($shell->script(waitUntil(textOnSite()."?.includes('<a href=\"/nieuws/open-dag\">De open dag</a>')")))->toBeTrue();

    // What the editor types next is no part of the link.
    $shell->keys(TEXT_EDITOR, ['!']);

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and($shell->script(valueAfter(frameReloaded(), 500)))->toBeFalse()
        ->and(draftText($page))->toBe('<p>Kom langs. Lees ook <a data-cms-link="'.Link::query()->where('page_id', $this->article->id)->sole()->id.'">De open dag</a>!</p>');

    $shell->assertNoJavaScriptErrors();
});

it('links words to a document of Media, which the site opens at its lasting link in a new tab', function (): void {
    $rules = Media::factory()->document()->create(['name' => 'reglement', 'path' => 'media/a/reglement.pdf', 'size' => 140_000]);
    $page = pageWithText('<p>Kom langs. Lees het reglement.</p>');
    $shell = textShell($page);

    $shell->script(markFrame());
    $shell->script(selectWords('reglement'));
    $shell->click('[data-path="tekst"] [data-command="link"]')
        ->click('[data-link-picker] [data-kind="file"]');

    expect($shell->script(waitUntil("document.querySelectorAll('[data-slot=\"link-picker-files\"] .linkrij').length === 1")))->toBeTrue();

    $shell->click('[data-slot="link-picker-files"] .linkrij');

    expect($shell->script(waitUntil("document.querySelector('[data-slot=\"link-picker-name\"]').textContent === 'reglement.pdf'")))->toBeTrue();

    $shell->click('[data-slot="link-picker-use"]');

    expect($shell->script(linkLineSays('reglement.pdf', 'Bestand uit Media · pdf · 140 kB · Opent in een nieuw tabblad.')))->toBeTrue()
        ->and($shell->script(waitUntil(textOnSite()."?.includes('/made-cms/file/{$rules->ulid}/reglement\">reglement</a>')")))->toBeTrue()
        ->and($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftText($page))->toBe('<p>Kom langs. Lees het <a data-cms-link="'.Link::query()->where('media_id', $rules->id)->sole()->id.'">reglement</a>.</p>');

    $shell->assertNoJavaScriptErrors();
});

it('says where a stored link to a document goes when the text opens', function (): void {
    $rules = Media::factory()->document()->create(['name' => 'reglement', 'path' => 'media/a/reglement.pdf', 'size' => 140_000]);
    $page = pageWithText('<p>Kom langs. Lees het <a data-cms-file="'.$rules->id.'">reglement</a>.</p>');
    $shell = textShell($page);

    expect($shell->script("() => document.querySelector('".TEXT_EDITOR." a')?.getAttribute('href')"))->toBe('#');

    $shell->script(selectWords('reglement', caret: true));

    expect($shell->script(linkLineSays('reglement.pdf', 'Bestand uit Media · pdf · 140 kB · Opent in een nieuw tabblad.')))->toBeTrue();

    $shell->assertNoJavaScriptErrors();
});

it('says in a line where the link under the caret goes, and hides it outside a link', function (): void {
    $gone = Page::factory()->published()->at('/weg')->create(['title' => 'Weg']);
    $page = pageWithText('<p>Kom langs. <a data-cms-page="'.$this->article->id.'">Bericht</a>, <a data-cms-page="'.$this->draft->id.'">kamp</a>, <a href="https://www.example.org/standen">standen</a>, <a href="mailto:info@example.org">mail</a> en <a data-cms-page="'.$gone->id.'">weg</a>.</p>');

    Link::query()->where('page_id', $gone->id)->update(['page_id' => null]);
    $shell = textShell($page);

    foreach ([
        'Bericht' => ['De open dag', 'Bericht · /nieuws/open-dag · Opent in hetzelfde tabblad.'],
        'kamp' => ['Zomerkamp', 'Pagina (concept) · /zomerkamp · Opent in hetzelfde tabblad.'],
        'standen' => ['example.org/standen', 'Extern adres · Opent in een nieuw tabblad.'],
        'mail' => ['info@example.org', 'E-mail · Opent het e-mailprogramma van de bezoeker.'],
        'weg' => ['Deze bestemming bestaat niet meer', 'Kies een andere bestemming'],
    ] as $words => [$title, $sub]) {
        $shell->script(selectWords($words, caret: true));

        expect($shell->script(linkLineSays($title, $sub)))->toBeTrue();
    }

    expect($shell->script("() => getComputedStyle([...document.querySelectorAll('".TEXT_EDITOR." a')].at(-1)).textDecorationStyle"))->toBe('dashed');

    $shell->script(selectWords('Kom', caret: true));

    expect($shell->script(waitUntil(linkLine().' === null')))->toBeTrue()
        ->and($shell->script("() => document.querySelector('[data-path=\"tekst\"] [data-command=\"link\"]').getAttribute('aria-pressed')"))->toBe('false');

    $shell->assertNoJavaScriptErrors();
});

it('keeps every link of a text when the editor changes other words', function (): void {
    $links = '<a data-cms-page="'.$this->about->id.'">ons</a>, <a data-cms-page="'.$this->draft->id.'" data-cms-new-tab="true">kamp</a> en <a href="mailto:info@example.org?subject=Een%20vraag">mail</a>.</p>';
    $page = pageWithText('<p>Kom langs. '.$links);
    $stored = $page->strips[1]['values']['tekst'];
    $shell = textShell($page);

    $shell->script(markFrame());
    $shell->script(selectWords('Kom'));
    $shell->keys(TEXT_EDITOR, ['H', 'i']);

    // A draft opens for nobody yet, so a visitor reads only its words.
    expect($shell->script(waitUntil(textOnSite()." === '<p>Hi langs. <a href=\"/over-ons\">ons</a>, kamp en <a href=\"mailto:info@example.org?subject=Een%20vraag\">mail</a>.</p>'")))->toBeTrue()
        ->and($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and($shell->script(valueAfter(frameReloaded(), 500)))->toBeFalse()
        ->and(draftText($page))->toBe(str_replace('Kom', 'Hi', $stored));

    $shell->assertNoJavaScriptErrors();
});

it('changes where a link goes and how it opens here, from the line', function (): void {
    $page = pageWithText('<p>Kom langs bij <a data-cms-page="'.$this->about->id.'">de <strong>hele</strong> club</a>.</p>');
    $shell = textShell($page, 'Kom langs');

    $shell->script(selectWords('hele', caret: true));
    $shell->click(LINK_LINE.' [data-command="link-change"]');

    expect($shell->script(waitUntil("document.querySelector('[data-slot=\"link-picker-name\"]').textContent === 'Over ons'")))->toBeTrue();

    $shell->click('[data-link-picker] [data-kind="address"]')
        ->type('[data-slot="link-picker-url"]', 'https://www.example.org/club');

    expect($shell->script(waitUntil("! document.querySelector('[data-slot=\"link-picker-place\"]').hidden")))->toBeTrue();

    $shell->click('[data-switch="new_tab"]')
        ->click('[data-switch="nofollow"]');

    expect($shell->script(waitUntil("document.querySelector('[data-switch=\"nofollow\"]').getAttribute('aria-checked') === 'true' && document.querySelector('[data-switch=\"new_tab\"]').getAttribute('aria-checked') === 'false'")))->toBeTrue();

    $shell->click('[data-slot="link-picker-use"]');

    expect($shell->script(linkLineSays('example.org/club', 'Extern adres · Opent in hetzelfde tabblad. Wijkt af van de standaard.')))->toBeTrue()
        ->and($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftText($page))->toBe('<p>Kom langs bij <a data-cms-link="'.linkTo('https://www.example.org/club')['link'].'" data-cms-new-tab="false" data-cms-rel="nofollow">de <strong>hele</strong> club</a>.</p>');

    // Opening it again shows what this place chose.
    $shell->click(LINK_LINE.' [data-command="link-change"]');

    expect($shell->script(waitUntil("document.querySelector('[data-link-picker]').open && document.querySelector('[data-switch=\"nofollow\"]').getAttribute('aria-checked') === 'true'")))->toBeTrue()
        ->and($shell->script("() => document.querySelector('[data-slot=\"link-picker-url\"]').value"))->toBe('https://www.example.org/club');

    $shell->assertNoJavaScriptErrors();
});

it('takes a link away and keeps its words, and the browser takes that back', function (): void {
    $page = pageWithText('<p>Kom langs bij <a data-cms-page="'.$this->about->id.'">de <strong>hele</strong> club</a>.</p>');
    $shell = textShell($page, 'Kom langs');
    $stored = $page->strips[1]['values']['tekst'];

    $shell->script(selectWords('hele', caret: true));
    $shell->click(LINK_LINE.' [data-command="link-remove"]');

    expect($shell->script(waitUntil(linkLine().' === null')))->toBeTrue()
        ->and($shell->script("() => document.activeElement === document.querySelector('".TEXT_EDITOR."') && getSelection().anchorNode.textContent === 'hele' && getSelection().anchorOffset === 4"))->toBeTrue()
        ->and($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftText($page))->toBe('<p>Kom langs bij de <strong>hele</strong> club.</p>');

    $shell->keys(TEXT_EDITOR, 'ControlOrMeta+z');

    expect($shell->script(waitUntil("document.querySelector('".TEXT_EDITOR." a')?.textContent === 'de hele club'")))->toBeTrue()
        ->and($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        // The draft says what is live again, so there is nothing to publish.
        ->and(Page::query()->findOrFail($page->id)->draft_strips)->toBeNull()
        ->and($page->strips[1]['values']['tekst'])->toBe($stored);

    $shell->assertNoJavaScriptErrors();
});

it('keeps the destination of a new link when the browser undoes and redoes it', function (): void {
    $page = pageWithText('<p>Kom langs. Word nu lid.</p>');
    $shell = textShell($page);

    $shell->script(selectWords('lid'));
    $shell->click('[data-path="tekst"] [data-command="link"]');
    useLinkToPage($shell, 'Lid worden');

    $shell->keys(TEXT_EDITOR, 'ControlOrMeta+z');

    expect($shell->script(waitUntil("document.querySelector('".TEXT_EDITOR." a') === null")))->toBeTrue();

    $shell->keys(TEXT_EDITOR, 'ControlOrMeta+Shift+z');

    expect($shell->script(waitUntil("document.querySelector('".TEXT_EDITOR." a') !== null")))->toBeTrue()
        ->and($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftText($page))->toBe('<p>Kom langs. Word nu <a data-cms-link="'.Link::query()->where('page_id', $this->join->id)->sole()->id.'">lid</a>.</p>');

    $shell->assertNoJavaScriptErrors();
});

it('puts the selection back when the editor leaves the picker without a choice', function (): void {
    $page = pageWithText('<p>Kom langs. Word nu lid.</p>');
    $shell = textShell($page);

    $shell->script(selectWords('Word nu'));
    $shell->click('[data-path="tekst"] [data-command="link"]');

    expect($shell->script(waitUntil("document.querySelector('[data-link-picker]').open")))->toBeTrue();

    $shell->keys('[data-slot="link-picker-page-search"]', 'Escape');

    expect($shell->script(waitUntil("! document.querySelector('[data-link-picker]').open && document.activeElement === document.querySelector('".TEXT_EDITOR."') && getSelection().toString() === 'Word nu'")))->toBeTrue()
        ->and($shell->script("() => document.querySelector('".TEXT_EDITOR."').innerHTML"))->toBe('<p>Kom langs. Word nu lid.</p>');

    $shell->assertNoJavaScriptErrors();
});

it('makes one link of a selection that holds another link', function (): void {
    $page = pageWithText('<p>Kom langs. Word nu <a data-cms-page="'.$this->about->id.'">lid</a> van de club.</p>');
    $shell = textShell($page);

    $shell->script("() => { const editor = document.querySelector('".TEXT_EDITOR."'); const [before, link, after] = editor.firstElementChild.childNodes; editor.focus(); getSelection().setBaseAndExtent(before, 11, after, 12); editor.dispatchEvent(new MouseEvent('mouseup', { bubbles: true })); }");

    expect($shell->script('() => getSelection().toString()'))->toBe('Word nu lid van de club')
        ->and($shell->script('() => '.linkLine()))->toBeNull();

    $shell->click('[data-path="tekst"] [data-command="link"]');
    useLinkToPage($shell, 'Lid worden');

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftText($page))->toBe('<p>Kom langs. <a data-cms-link="'.Link::query()->where('page_id', $this->join->id)->sole()->id.'">Word nu lid van de club</a>.</p>');

    $shell->assertNoJavaScriptErrors();
});

it('links words in a cell of a table, with the buttons of the table and the line of the link both in view', function (): void {
    $page = pageWithText('<p>Kom langs.</p><table><thead><tr><th>Dag</th><th>Tijd</th></tr></thead><tbody><tr><td>Dinsdag</td><td>19:00</td></tr></tbody></table>');
    $shell = textShell($page);

    $shell->script(selectWords('Dinsdag'));
    $shell->click('[data-path="tekst"] [data-command="link"]');
    useLinkToPage($shell, 'Lid worden');

    expect($shell->script(linkLineSays('Lid worden', 'Pagina · /lid-worden · Opent in hetzelfde tabblad.')))->toBeTrue()
        ->and($shell->script("() => { const table = document.querySelector('[data-path=\"tekst\"] [data-slot=\"table\"]'); const line = document.querySelector('".LINK_LINE."'); return ! table.hidden && table.getBoundingClientRect().bottom <= line.getBoundingClientRect().top; }"))->toBeTrue()
        ->and($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftText($page))->toContain('<td><a data-cms-link="'.Link::query()->where('page_id', $this->join->id)->sole()->id.'">Dinsdag</a></td>');

    $shell->assertNoJavaScriptErrors();
});

it('selects the word an editor double-clicks, though the first click hides the line of the link above it', function (): void {
    $days = implode('', array_map(static fn (string $day): string => "<p>{$day}</p>", ['Maandag', 'Dinsdag', 'Woensdag', 'Donderdag', 'Vrijdag', 'Zaterdag']));
    $page = pageWithText('<p>Kom langs bij <a data-cms-page="'.$this->about->id.'">de club</a>.</p>'.$days);
    $shell = textShell($page, 'Kom langs');

    $shell->script(selectWords('de club', caret: true));

    expect($shell->script(linkLineSays('Over ons', 'Pagina · /over-ons · Opent in hetzelfde tabblad.')))->toBeTrue();

    $shell->page()->locator(TEXT_EDITOR.' p:nth-child(3)')->dblclick(['position' => ['x' => 12, 'y' => 10]]);

    expect($shell->script('() => getSelection().toString()'))->toBe('Dinsdag')
        ->and($shell->script(waitUntil(linkLine().' === null')))->toBeTrue();

    $shell->assertNoJavaScriptErrors();
});

it('reaches the buttons of the line with the keyboard, named by the link they work on', function (): void {
    $page = pageWithText('<p>Kom langs bij <a data-cms-page="'.$this->about->id.'">de club</a>.</p>');
    $shell = textShell($page, 'Kom langs');

    $shell->script(selectWords('de club', caret: true));
    $shell->script(linkLineSays('Over ons', 'Pagina · /over-ons · Opent in hetzelfde tabblad.'));
    $shell->keys(TEXT_EDITOR, 'Shift+Tab');

    expect($shell->script('() => document.activeElement?.dataset.command'))->toBe('link-remove')
        ->and($shell->script("() => document.querySelector('".LINK_LINE."').getAttribute('aria-labelledby').split(' ').map((id) => document.getElementById(id).textContent).join(', ')"))->toBe('Over ons, Pagina · /over-ons · Opent in hetzelfde tabblad.');

    $shell->keys(LINK_LINE.' [data-command="link-remove"]', 'Shift+Tab');
    $shell->keys(LINK_LINE.' [data-command="link-change"]', 'Enter');

    expect($shell->script(waitUntil("document.querySelector('[data-link-picker]').open && document.querySelector('[data-slot=\"link-picker-name\"]').textContent === 'Over ons'")))->toBeTrue();

    $shell->assertNoJavaScriptErrors();
});

it('keeps a link of a pasted table only when the browser reads its address as one a link may have', function (): void {
    $page = pageWithText('<p>Kom langs.</p>');
    $shell = textShell($page);
    $cells = implode('', array_map(
        static fn (string $address): string => '<td><a href="'.$address.'">woord</a></td>',
        ['https://www.example.org/a', 'java&#9;script:alert(1)', 'java&#10;script:alert(1)', '//example.org/b', '/\\example.org/c'],
    ));
    $pasted = json_encode('<table><tr>'.$cells.'</tr></table>', JSON_THROW_ON_ERROR);

    $shell->script(selectWords('langs.', caret: true));
    $shell->script("() => { const data = new DataTransfer(); data.setData('text/html', {$pasted}); document.querySelector('".TEXT_EDITOR."').dispatchEvent(new ClipboardEvent('paste', { clipboardData: data, bubbles: true, cancelable: true })); }");

    expect($shell->script("() => [...document.querySelectorAll('".TEXT_EDITOR." a')].map((link) => link.getAttribute('href'))"))->toBe(['https://www.example.org/a'])
        ->and($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftText($page))->toContain('<td><a data-cms-link="'.linkTo('https://www.example.org/a')['link'].'">woord</a></td>'.str_repeat('<td>woord</td>', 4));

    $shell->assertNoJavaScriptErrors();
});

it('shows the line of a link in the dark theme', function (): void {
    $page = pageWithText('<p>Kom langs bij <a data-cms-page="'.$this->about->id.'">de club</a>.</p>');
    $shell = visit('/made-cms/pages/'.$page->id.'/edit')->inDarkMode();

    expect($shell->script(waitUntil("document.querySelector('.bewerkframe').contentDocument?.querySelector('made-cms-outlines')?.shadowRoot?.querySelectorAll('.omlijning').length === 2")))->toBeTrue();

    $shell->withinFrame('.bewerkframe', fn ($frame) => $frame->click('[data-strip="tekst"] .tab'));

    expect($shell->script(waitUntil("document.querySelector('".TEXT_EDITOR." a') !== null")))->toBeTrue();

    $shell->script(selectWords('de club', caret: true));

    expect($shell->script(linkLineSays('Over ons', 'Pagina · /over-ons · Opent in hetzelfde tabblad.')))->toBeTrue()
        ->and($shell->script("() => getComputedStyle(document.querySelector('".LINK_LINE."')).backgroundColor !== getComputedStyle(document.querySelector('".TEXT_EDITOR."').closest('.opmaak')).backgroundColor"))->toBeTrue();

    $shell->assertNoJavaScriptErrors();
});
