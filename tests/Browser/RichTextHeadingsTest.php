<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Page;

const SUBHEADING_LIST = '<ul><li>Jeugd</li></ul>';
const SUBHEADING_TABLE = '<table><tbody><tr><td>Dinsdag</td><td>19:00</td></tr></tbody></table>';

beforeEach(function (): void {
    useWorkbenchSite();

    $this->page = Page::factory()->published()->at('/')->withStrips([
        storedStrip('hero', ['kop' => 'Welkom bij de club', 'intro' => '<p>Wij spelen tafeltennis.</p>'], id: 'hero'),
        storedStrip('tekst', [
            'kop' => 'Trainen',
            'tekst' => '<p>Kom langs.</p><h3>Tijden</h3><p>Elke dinsdag.</p>'.SUBHEADING_LIST.SUBHEADING_TABLE.'<p>Tot dan.</p>',
        ], id: 'tekst'),
    ])->create(['title' => 'Home']);

    $this->actingAs(Editor::factory()->create(), 'made-cms');
});

/**
 * The edit shell with the strip Tekst chosen; its text takes sub-headings at h3 and h4.
 */
function subheadingShell(Page $page): mixed
{
    return openStrip($page, 'tekst', "document.querySelector('[data-path=\"tekst\"] [contenteditable] h3') !== null");
}

/**
 * A script that puts the caret at the end of the block in the text of the strip Tekst that holds the words.
 */
function caretInBlock(string $words): string
{
    $quoted = json_encode($words, JSON_THROW_ON_ERROR);

    return "() => { const editor = document.querySelector('[data-path=\"tekst\"] [contenteditable]'); const block = [...editor.querySelectorAll('p, h3, h4, li, td, th')].find((each) => each.textContent === {$quoted}); editor.focus(); const range = document.createRange(); range.selectNodeContents(block); range.collapse(false); getSelection().removeAllRanges(); getSelection().addRange(range); editor.dispatchEvent(new KeyboardEvent('keyup', { bubbles: true })); }";
}

/**
 * A script that pastes the HTML and the text into the text of the strip Tekst, as a paste from another program does.
 */
function pasteInSubheadingText(string $html, string $text): string
{
    $data = json_encode(['html' => $html, 'text' => $text], JSON_THROW_ON_ERROR);

    return "() => { const pasted = {$data}; const data = new DataTransfer(); data.setData('text/html', pasted.html); data.setData('text/plain', pasted.text); document.querySelector('[data-path=\"tekst\"] [contenteditable]').dispatchEvent(new ClipboardEvent('paste', { clipboardData: data, bubbles: true, cancelable: true })); }";
}

/**
 * A JavaScript expression: the name of the block on the button of the text of the strip Tekst.
 */
function blockOnButton(): string
{
    return "document.querySelector('[data-path=\"tekst\"] [data-slot=\"block-name\"]').textContent";
}

/**
 * A JavaScript expression: the HTML in the editor of the strip Tekst.
 */
function subheadingEditor(): string
{
    return "document.querySelector('[data-path=\"tekst\"] [contenteditable]').innerHTML";
}

it('has no choice of block in rich text that takes no sub-headings', function (): void {
    $shell = openStrip($this->page, 'hero', "document.querySelector('[data-path=\"intro\"] [contenteditable]')?.textContent === 'Wij spelen tafeltennis.'");

    expect($shell->script("() => document.querySelector('[data-path=\"intro\"] [data-slot=\"block\"]').hidden"))->toBeTrue()
        ->and($shell->script("() => document.querySelector('[data-path=\"intro\"] [data-slot=\"blocks\"]').hidden"))->toBeTrue();

    $shell->assertNoJavaScriptErrors();
});

it('shows the block the caret is in on the first button of the toolbar', function (): void {
    $shell = subheadingShell($this->page);

    expect($shell->script("() => document.querySelector('[data-path=\"tekst\"] [data-slot=\"toolbar\"] > button').dataset.slot"))->toBe('block')
        ->and($shell->script("() => document.querySelector('[data-path=\"tekst\"] [data-slot=\"block\"]').hidden"))->toBeFalse();

    $shell->script(caretInBlock('Tijden'));

    expect($shell->script(waitUntil(blockOnButton()." === 'Tussenkop'")))->toBeTrue()
        ->and($shell->script("() => document.querySelector('[data-path=\"tekst\"] [data-slot=\"block\"]').getAttribute('aria-label')"))->toBe('Soort tekst: Tussenkop. Wijzigen')
        // A heading in the editor is not bold to the browser, so Vet does not look pressed in it.
        ->and($shell->script("() => document.querySelector('[data-path=\"tekst\"] [data-command=\"bold\"]').getAttribute('aria-pressed')"))->toBe('false');

    $shell->script(caretInBlock('Elke dinsdag.'));

    expect($shell->script(waitUntil(blockOnButton()." === 'Alinea'")))->toBeTrue();

    $shell->assertNoJavaScriptErrors();
});

it('makes a sub-heading of a paragraph, saves it and shows it in the frame without reloading it', function (): void {
    $shell = subheadingShell($this->page);

    $shell->script(markFrame());
    $shell->script(caretInBlock('Elke dinsdag.'));
    $shell->click('[data-path="tekst"] [data-slot="block"]');

    expect($shell->script(waitUntil("! document.querySelector('[data-path=\"tekst\"] [data-slot=\"blocks\"]').hidden")))->toBeTrue()
        ->and($shell->script("() => [...document.querySelectorAll('[data-path=\"tekst\"] [data-slot=\"blocks\"] [role=\"option\"]')].map((option) => [option.querySelector('[data-slot=\"level-label\"]').textContent, option.querySelector('[data-slot=\"level-description\"]').textContent, option.getAttribute('aria-selected')])"))
        ->toBe([['', 'Alinea', 'true'], ['H3', 'Tussenkop', 'false'], ['H4', 'Kleine tussenkop', 'false']]);

    $shell->click('[data-path="tekst"] [data-slot="blocks"] [role="option"]:nth-child(3)');

    $html = '<p>Kom langs.</p><h3>Tijden</h3><h4>Elke dinsdag.</h4>'.SUBHEADING_LIST.SUBHEADING_TABLE.'<p>Tot dan.</p>';

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftOf($this->page, 'tekst')['values']['tekst'] ?? null)->toBe($html)
        ->and($shell->script(waitUntil(siteInFrame()."?.querySelector('[data-cms-strip=\"tekst\"] [data-cms-field=\"tekst\"] h4')?.textContent === 'Elke dinsdag.'")))->toBeTrue()
        ->and($shell->script('() => '.frameReloaded()))->toBeFalse()
        ->and($shell->script("() => document.querySelector('[data-path=\"tekst\"] [data-slot=\"blocks\"]').hidden"))->toBeTrue()
        ->and($shell->script('() => '.blockOnButton()))->toBe('Kleine tussenkop')
        // The editor keeps the focus, so the editor types on in the new sub-heading.
        ->and($shell->script("() => document.activeElement === document.querySelector('[data-path=\"tekst\"] [contenteditable]')"))->toBeTrue();

    $shell->assertNoJavaScriptErrors();
});

it('chooses a block with the keyboard and closes the choice with Escape', function (): void {
    $shell = subheadingShell($this->page);
    $active = "document.getElementById(document.querySelector('[data-path=\"tekst\"] [data-slot=\"blocks\"]').getAttribute('aria-activedescendant'))?.querySelector('[data-slot=\"level-description\"]').textContent";

    $shell->script(caretInBlock('Kom langs.'));
    $shell->keys('[data-path="tekst"] [data-slot="block"]', 'Enter');

    expect($shell->script(waitUntil("{$active} === 'Alinea' && document.activeElement?.dataset.slot === 'blocks'")))->toBeTrue();

    $shell->keys('[data-path="tekst"] [data-slot="blocks"]', 'ArrowDown')
        ->keys('[data-path="tekst"] [data-slot="blocks"]', 'Enter');

    expect($shell->script(waitUntil(subheadingEditor().".startsWith('<h3>Kom langs.</h3>')")))->toBeTrue()
        ->and($shell->script("() => document.activeElement === document.querySelector('[data-path=\"tekst\"] [contenteditable]')"))->toBeTrue();

    $shell->keys('[data-path="tekst"] [data-slot="block"]', 'Enter')
        ->keys('[data-path="tekst"] [data-slot="blocks"]', 'End')
        ->keys('[data-path="tekst"] [data-slot="blocks"]', 'Escape');

    expect($shell->script(waitUntil("document.activeElement?.dataset.slot === 'block'")))->toBeTrue()
        ->and($shell->script("() => document.querySelector('[data-path=\"tekst\"] [data-slot=\"blocks\"]').hidden"))->toBeTrue()
        ->and($shell->script('() => '.subheadingEditor().".startsWith('<h3>Kom langs.</h3>')"))->toBeTrue();

    $shell->assertNoJavaScriptErrors();
});

it('turns a sub-heading back into a paragraph', function (): void {
    $shell = subheadingShell($this->page);

    $shell->script(caretInBlock('Tijden'));
    $shell->click('[data-path="tekst"] [data-slot="block"]')
        ->click('[data-path="tekst"] [data-slot="blocks"] [role="option"]:nth-child(1)');

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftOf($this->page, 'tekst')['values']['tekst'] ?? null)->toBe('<p>Kom langs.</p><p>Tijden</p><p>Elke dinsdag.</p>'.SUBHEADING_LIST.SUBHEADING_TABLE.'<p>Tot dan.</p>');

    $shell->assertNoJavaScriptErrors();
});

it('starts a paragraph after a sub-heading with Enter', function (): void {
    $shell = subheadingShell($this->page);

    $shell->script(caretInBlock('Tijden'));
    $shell->keys('[data-path="tekst"] [contenteditable]', 'Enter');
    $shell->script("() => document.execCommand('insertText', false, 'Voor iedereen.')");

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftOf($this->page, 'tekst')['values']['tekst'] ?? null)->toStartWith('<p>Kom langs.</p><h3>Tijden</h3><p>Voor iedereen.</p><p>Elke dinsdag.</p>');

    $shell->assertNoJavaScriptErrors();
});

it('offers no sub-heading in a list or a table, where the button says Alinea', function (string $words): void {
    $shell = subheadingShell($this->page);

    $shell->script(caretInBlock($words));

    expect($shell->script(waitUntil("document.querySelector('[data-path=\"tekst\"] [data-slot=\"block\"]').disabled")))->toBeTrue()
        ->and($shell->script('() => '.blockOnButton()))->toBe('Alinea');

    $shell->script(caretInBlock('Tot dan.'));

    expect($shell->script(waitUntil("! document.querySelector('[data-path=\"tekst\"] [data-slot=\"block\"]').disabled")))->toBeTrue();

    $shell->assertNoJavaScriptErrors();
})->with(['a list' => 'Jeugd', 'a cell' => 'Dinsdag']);

it('makes a sub-heading a paragraph before it becomes a list, and puts a table below it', function (string $command, string $start): void {
    $shell = subheadingShell($this->page);

    $shell->script(caretInBlock('Tijden'));
    $shell->click('[data-path="tekst"] [data-command="'.$command.'"]');

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftOf($this->page, 'tekst')['values']['tekst'] ?? null)->toStartWith($start)
        ->and($shell->script("() => document.querySelector('[data-path=\"tekst\"] [contenteditable] :is(li, td) h3')"))->toBeNull();

    $shell->assertNoJavaScriptErrors();
})->with([
    'bullets' => ['bullets', '<p>Kom langs.</p><ul><li>Tijden</li></ul>'],
    'numbers' => ['numbers', '<p>Kom langs.</p><ol><li>Tijden</li></ol>'],
    'a table' => ['table', '<p>Kom langs.</p><h3>Tijden</h3><table>'],
]);

it('keeps a pasted heading as the nearest sub-heading the text takes', function (string $html, string $kept): void {
    $shell = subheadingShell($this->page);

    $shell->script(caretInBlock('Tot dan.'));
    $shell->keys('[data-path="tekst"] [contenteditable]', 'Enter');
    $shell->script(pasteInSubheadingText($html, 'Kop'));

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftOf($this->page, 'tekst')['values']['tekst'] ?? null)->toBe('<p>Kom langs.</p><h3>Tijden</h3><p>Elke dinsdag.</p>'.SUBHEADING_LIST.SUBHEADING_TABLE.'<p>Tot dan.</p>'.$kept);

    $shell->assertNoJavaScriptErrors();
})->with([
    'an h1, above the levels' => ['<h1>Kop</h1><p>Met <strong>vet</strong>.</p>', '<h3>Kop</h3><p>Met vet.</p>'],
    'an h2, above the levels' => ['<h2 style="color:red">Kop</h2>', '<h3>Kop</h3>'],
    'an h4, a level it takes' => ['<h4>Kop</h4>', '<h4>Kop</h4>'],
    'an h5, below the levels' => ['<h5>Kop</h5>', '<h4>Kop</h4>'],
    'Word' => [
        (string) file_get_contents(__DIR__.'/../Fixtures/RichText/word-headings.html'),
        '<h3>Jaarverslag</h3><p>Het was een goed jaar voor de club.</p><h3>Inleiding</h3><p>We hebben vier nieuwe teams.</p><h3>Cijfers</h3><h4>Leden per team</h4>',
    ],
    'Google Docs' => [
        (string) file_get_contents(__DIR__.'/../Fixtures/RichText/google-docs-headings.html'),
        '<h3>Openingstijden</h3><p>We zijn open van maandag tot en met zaterdag.</p><h3>Feestdagen</h3><p>Op feestdagen zijn we dicht.</p>',
    ],
]);

it('pastes a heading in the middle of a paragraph as a block of its own', function (): void {
    $shell = subheadingShell($this->page);

    // The caret between "Kom" and "langs."
    $shell->script("() => { const editor = document.querySelector('[data-path=\"tekst\"] [contenteditable]'); const text = editor.querySelector('p').firstChild; editor.focus(); const range = document.createRange(); range.setStart(text, 4); range.collapse(true); getSelection().removeAllRanges(); getSelection().addRange(range); }");
    $shell->script(pasteInSubheadingText('<h2>Kop</h2>', 'Kop'));

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftOf($this->page, 'tekst')['values']['tekst'] ?? null)->toStartWith('<p>Kom</p><h3>Kop</h3><p>langs.</p><h3>Tijden</h3>');

    $shell->assertNoJavaScriptErrors();
});

it('pastes a heading in a list or a cell as its words', function (string $words, string $kept): void {
    $shell = subheadingShell($this->page);

    $shell->script(caretInBlock($words));
    $shell->script(pasteInSubheadingText('<h2>Kop</h2>', 'Kop'));

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftOf($this->page, 'tekst')['values']['tekst'] ?? null)->toContain($kept);

    $shell->assertNoJavaScriptErrors();
})->with([
    'a list' => ['Jeugd', '<ul><li>JeugdKop</li></ul>'],
    'a cell' => ['Dinsdag', '<td>DinsdagKop</td>'],
]);

it('chooses a block in the large window, where Escape closes only the choice', function (): void {
    $shell = subheadingShell($this->page);

    $shell->click('[data-path="tekst"] [data-slot="expand"]');

    expect($shell->script(waitUntil("document.querySelector('[data-expand]').open")))->toBeTrue();

    $shell->script(caretInBlock('Elke dinsdag.'));
    $shell->click('[data-expand] [data-slot="block"]')
        ->keys('[data-expand] [data-slot="blocks"]', 'Escape');

    expect($shell->script(valueAfter("document.querySelector('[data-expand]').open && document.querySelector('[data-expand] [data-slot=\"blocks\"]').hidden")))->toBeTrue();

    $shell->click('[data-expand] [data-slot="block"]')
        ->click('[data-expand] [data-slot="blocks"] [role="option"]:nth-child(2)')
        ->click('[data-slot="expand-done"]');

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftOf($this->page, 'tekst')['values']['tekst'] ?? null)->toStartWith('<p>Kom langs.</p><h3>Tijden</h3><h3>Elke dinsdag.</h3>');

    $shell->assertNoJavaScriptErrors();
});

it('undoes a sub-heading with the undo of the browser', function (): void {
    $shell = subheadingShell($this->page);

    $shell->script(caretInBlock('Elke dinsdag.'));
    $shell->click('[data-path="tekst"] [data-slot="block"]')
        ->click('[data-path="tekst"] [data-slot="blocks"] [role="option"]:nth-child(2)');

    expect($shell->script(waitUntil(subheadingEditor().".includes('<h3>Elke dinsdag.</h3>')")))->toBeTrue();

    $shell->keys('[data-path="tekst"] [contenteditable]', 'ControlOrMeta+z');

    expect($shell->script(waitUntil(subheadingEditor().".includes('<p>Elke dinsdag.</p>') && ".blockOnButton()." === 'Alinea'")))->toBeTrue()
        ->and($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftOf($this->page, 'tekst')['values']['tekst'] ?? null)->toStartWith('<p>Kom langs.</p><h3>Tijden</h3><p>Elke dinsdag.</p>');

    $shell->assertNoJavaScriptErrors();
});
