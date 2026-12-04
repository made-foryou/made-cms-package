<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Page;

const TRAINING_TABLE = '<table><thead><tr><th>Dag</th><th>Tijd</th></tr></thead><tbody><tr><td>Dinsdag</td><td>19:00</td></tr></tbody></table>';

beforeEach(function (): void {
    useWorkbenchSite();

    $this->page = Page::factory()->published()->at('/')->withStrips([
        storedStrip('hero', ['kop' => 'Welkom bij de club', 'intro' => '<p>Wij spelen tafeltennis.</p>'], id: 'hero'),
        storedStrip('tekst', ['kop' => 'Trainen', 'tekst' => '<p>Kom langs.</p>'.TRAINING_TABLE], id: 'tekst'),
    ])->create(['title' => 'Home']);

    $this->actingAs(Editor::factory()->create(), 'made-cms');
});

/**
 * The edit shell with the strip Tekst chosen and its table in the panel.
 */
function tableShell(Page $page): mixed
{
    return openStrip($page, 'tekst', "document.querySelector('[data-path=\"tekst\"] [contenteditable] table') !== null");
}

/**
 * A script that puts the caret in the cell of the text of the strip Tekst that holds the words, its content selected.
 */
function caretInCell(string $words): string
{
    $quoted = json_encode($words, JSON_THROW_ON_ERROR);

    return "() => { const editor = document.querySelector('[data-path=\"tekst\"] [contenteditable]'); const cell = [...editor.querySelectorAll('th, td')].find((each) => each.textContent === {$quoted}); editor.focus(); const range = document.createRange(); range.selectNodeContents(cell); getSelection().removeAllRanges(); getSelection().addRange(range); editor.dispatchEvent(new KeyboardEvent('keyup', { bubbles: true })); }";
}

/**
 * A JavaScript expression: the words of the cell the caret is in, or null outside a cell.
 */
function cellOfCaret(): string
{
    return "(getSelection().anchorNode?.nodeType === 1 ? getSelection().anchorNode : getSelection().anchorNode?.parentElement)?.closest('th, td')?.textContent ?? null";
}

/**
 * A script that pastes the HTML and the text into the text of the strip Tekst, as a paste from another program does.
 */
function pasteInTable(string $html, string $text): string
{
    $data = json_encode(['html' => $html, 'text' => $text], JSON_THROW_ON_ERROR);

    return "() => { const pasted = {$data}; const data = new DataTransfer(); data.setData('text/html', pasted.html); data.setData('text/plain', pasted.text); document.querySelector('[data-path=\"tekst\"] [contenteditable]').dispatchEvent(new ClipboardEvent('paste', { clipboardData: data, bubbles: true, cancelable: true })); }";
}

it('has no button for a table in rich text that takes no tables', function (): void {
    $shell = openStrip($this->page, 'hero', "document.querySelector('[data-path=\"intro\"] [contenteditable]')?.textContent === 'Wij spelen tafeltennis.'");

    expect($shell->script("() => document.querySelector('[data-path=\"intro\"] [data-command=\"table\"]').hidden"))->toBeTrue()
        ->and($shell->script("() => document.querySelector('[data-path=\"intro\"] [data-slot=\"table\"]').hidden"))->toBeTrue();

    $shell->assertNoJavaScriptErrors();
});

it('shows the buttons of a table while the caret is in one', function (): void {
    $shell = tableShell($this->page);

    expect($shell->script("() => document.querySelector('[data-path=\"tekst\"] [data-slot=\"table\"]').hidden"))->toBeTrue();

    $shell->script(caretInCell('Dinsdag'));

    expect($shell->script(waitUntil("! document.querySelector('[data-path=\"tekst\"] [data-slot=\"table\"]').hidden")))->toBeTrue()
        ->and($shell->script("() => document.querySelector('[data-path=\"tekst\"] [data-command=\"table\"]').getAttribute('aria-pressed')"))->toBe('true')
        ->and($shell->script("() => document.querySelector('[data-path=\"tekst\"] [data-command=\"header\"]').getAttribute('aria-pressed')"))->toBe('true');

    // Back in the paragraph above the table, the buttons go.
    $shell->script("() => { const paragraph = document.querySelector('[data-path=\"tekst\"] [contenteditable] p'); const range = document.createRange(); range.selectNodeContents(paragraph); range.collapse(false); getSelection().removeAllRanges(); getSelection().addRange(range); paragraph.dispatchEvent(new KeyboardEvent('keyup', { bubbles: true })); }");

    expect($shell->script(waitUntil("document.querySelector('[data-path=\"tekst\"] [data-slot=\"table\"]').hidden")))->toBeTrue()
        ->and($shell->script("() => document.querySelector('[data-path=\"tekst\"] [data-command=\"table\"]').getAttribute('aria-pressed')"))->toBe('false');

    $shell->assertNoJavaScriptErrors();
});

it('inserts a table with a header row, two rows and three columns, and fills it cell by cell with Tab', function (): void {
    $shell = tableShell($this->page);

    // The caret at the end of the text, below the table.
    $shell->script("() => { const editor = document.querySelector('[data-path=\"tekst\"] [contenteditable]'); editor.focus(); const range = document.createRange(); range.selectNodeContents(editor.lastElementChild); range.collapse(false); getSelection().removeAllRanges(); getSelection().addRange(range); }");
    $shell->click('[data-path="tekst"] [data-command="table"]');

    expect($shell->script(waitUntil("document.querySelectorAll('[data-path=\"tekst\"] [contenteditable] table').length === 2")))->toBeTrue()
        ->and($shell->script("() => { const table = document.querySelectorAll('[data-path=\"tekst\"] [contenteditable] table')[1]; return [table.tHead.rows[0].cells.length, table.tBodies[0].rows.length, table.tBodies[0].rows[0].cells.length]; }"))->toBe([3, 2, 3])
        ->and($shell->script("() => document.querySelectorAll('[data-path=\"tekst\"] [contenteditable] table')[1].tHead.rows[0].cells[0].contains(getSelection().anchorNode)"))->toBeTrue()
        ->and($shell->script("() => document.querySelector('[data-path=\"tekst\"] [data-slot=\"table\"]').hidden"))->toBeFalse();

    foreach (['Groep', 'Dag', 'Tijd', 'Jeugd'] as $words) {
        $shell->script("() => document.execCommand('insertText', false, ".json_encode($words).')');
        $shell->keys('[data-path="tekst"] [contenteditable]', 'Tab');
    }

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftOf($this->page, 'tekst')['values']['tekst'] ?? null)->toBe('<p>Kom langs.</p>'.TRAINING_TABLE
            .'<table><thead><tr><th>Groep</th><th>Dag</th><th>Tijd</th></tr></thead>'
            .'<tbody><tr><td>Jeugd</td><td></td><td></td></tr><tr><td></td><td></td><td></td></tr></tbody></table>')
        ->and($shell->script("() => document.querySelector('[data-path=\"tekst\"] [contenteditable]').lastElementChild.tagName"))->toBe('P');

    $shell->assertNoJavaScriptErrors();
});

it('goes through the cells with Tab and Shift+Tab, and leaves the table from its first and last cell', function (): void {
    $shell = tableShell($this->page);

    $shell->script(caretInCell('Dag'));
    $shell->keys('[data-path="tekst"] [contenteditable]', 'Tab');

    expect($shell->script('() => '.cellOfCaret()))->toBe('Tijd');

    $shell->keys('[data-path="tekst"] [contenteditable]', 'Tab');

    expect($shell->script('() => '.cellOfCaret()))->toBe('Dinsdag');

    $shell->keys('[data-path="tekst"] [contenteditable]', 'Shift+Tab');

    expect($shell->script('() => '.cellOfCaret()))->toBe('Tijd');

    // From the first cell Shift+Tab leaves the text, to the buttons of the table above it.
    $shell->script(caretInCell('Dag'));
    $shell->keys('[data-path="tekst"] [contenteditable]', 'Shift+Tab');

    expect($shell->script(waitUntil("document.activeElement === document.querySelector('[data-path=\"tekst\"] [data-command=\"table-remove\"]')")))->toBeTrue();

    // From the last cell Tab leaves the text: the keyboard never gets stuck in a table.
    $shell->script(caretInCell('19:00'));
    $shell->keys('[data-path="tekst"] [contenteditable]', 'Tab');

    expect($shell->script(waitUntil("document.activeElement !== document.querySelector('[data-path=\"tekst\"] [contenteditable]')")))->toBeTrue();

    $shell->assertNoJavaScriptErrors();
});

it('goes to the cell below with Enter, and from the last row to the text below the table', function (): void {
    $shell = tableShell($this->page);

    $shell->script(caretInCell('Tijd'));
    $shell->keys('[data-path="tekst"] [contenteditable]', 'Enter');

    expect($shell->script('() => '.cellOfCaret()))->toBe('19:00');

    $shell->keys('[data-path="tekst"] [contenteditable]', 'Enter');

    expect($shell->script('() => '.cellOfCaret()))->toBeNull();

    $shell->script("() => document.execCommand('insertText', false, 'Tot dan.')");

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftOf($this->page, 'tekst')['values']['tekst'] ?? null)->toBe('<p>Kom langs.</p>'.TRAINING_TABLE.'<p>Tot dan.</p>');

    $shell->assertNoJavaScriptErrors();
});

it('changes the rows and columns of a table with its buttons', function (string $command, string $stored): void {
    $shell = tableShell($this->page);

    $shell->script(caretInCell('Dinsdag'));

    expect($shell->script(waitUntil("! document.querySelector('[data-path=\"tekst\"] [data-slot=\"table\"]').hidden")))->toBeTrue();

    $shell->click('[data-path="tekst"] [data-command="'.$command.'"]');

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftOf($this->page, 'tekst')['values']['tekst'] ?? null)->toBe($stored);

    $shell->assertNoJavaScriptErrors();
})->with([
    'a row above' => ['row-above', '<p>Kom langs.</p><table><thead><tr><th>Dag</th><th>Tijd</th></tr></thead><tbody><tr><td></td><td></td></tr><tr><td>Dinsdag</td><td>19:00</td></tr></tbody></table>'],
    'a row below' => ['row-below', '<p>Kom langs.</p><table><thead><tr><th>Dag</th><th>Tijd</th></tr></thead><tbody><tr><td>Dinsdag</td><td>19:00</td></tr><tr><td></td><td></td></tr></tbody></table>'],
    'the row away, so the header row is the only row' => ['row-remove', '<p>Kom langs.</p><table><tbody><tr><td>Dag</td><td>Tijd</td></tr></tbody></table>'],
    'a column to the left' => ['column-left', '<p>Kom langs.</p><table><thead><tr><th></th><th>Dag</th><th>Tijd</th></tr></thead><tbody><tr><td></td><td>Dinsdag</td><td>19:00</td></tr></tbody></table>'],
    'a column to the right' => ['column-right', '<p>Kom langs.</p><table><thead><tr><th>Dag</th><th></th><th>Tijd</th></tr></thead><tbody><tr><td>Dinsdag</td><td></td><td>19:00</td></tr></tbody></table>'],
    'the column away' => ['column-remove', '<p>Kom langs.</p><table><thead><tr><th>Tijd</th></tr></thead><tbody><tr><td>19:00</td></tr></tbody></table>'],
    'the header row off' => ['header', '<p>Kom langs.</p><table><tbody><tr><td>Dag</td><td>Tijd</td></tr><tr><td>Dinsdag</td><td>19:00</td></tr></tbody></table>'],
    'the table away' => ['table-remove', '<p>Kom langs.</p>'],
]);

it('makes the first row the header row and keeps what it holds', function (): void {
    $this->page->update(['strips' => [
        storedStrip('hero', ['kop' => 'Welkom bij de club', 'intro' => '<p>Wij spelen tafeltennis.</p>'], id: 'hero'),
        storedStrip('tekst', ['kop' => 'Trainen', 'tekst' => '<table><tbody><tr><td>Dag</td><td>Tijd</td></tr><tr><td>Dinsdag</td><td>19:00</td></tr></tbody></table>'], id: 'tekst'),
    ]]);
    $shell = tableShell($this->page);

    $shell->script(caretInCell('Dinsdag'));

    expect($shell->script(waitUntil("document.querySelector('[data-path=\"tekst\"] [data-command=\"header\"]').getAttribute('aria-pressed') === 'false'")))->toBeTrue();

    $shell->click('[data-path="tekst"] [data-command="header"]');

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftOf($this->page, 'tekst')['values']['tekst'] ?? null)->toBe(TRAINING_TABLE)
        ->and($shell->script("() => document.querySelector('[data-path=\"tekst\"] [data-command=\"header\"]').getAttribute('aria-pressed')"))->toBe('true')
        ->and($shell->script('() => '.cellOfCaret()))->toBe('Dinsdag');

    $shell->assertNoJavaScriptErrors();
});

it('shows a changed table in the frame without reloading it', function (): void {
    $shell = tableShell($this->page);

    $shell->script(markFrame());
    $shell->script(caretInCell('Dinsdag'));
    $shell->click('[data-path="tekst"] [data-command="row-below"]');
    $shell->script("() => document.execCommand('insertText', false, 'Donderdag')");

    expect($shell->script(waitUntil(siteInFrame()."?.querySelector('[data-cms-field=\"tekst\"] tbody tr:nth-child(2) td')?.textContent === 'Donderdag'")))->toBeTrue()
        ->and($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and($shell->script(valueAfter(frameReloaded())))->toBeFalse();

    $shell->assertNoJavaScriptErrors();
});

it('keeps a table pasted from a spreadsheet or a text, with the rest as plain text', function (string $fixture, string $pasted): void {
    $shell = tableShell($this->page);
    $html = (string) file_get_contents(__DIR__.'/../Fixtures/RichText/'.$fixture);

    // The caret in an empty paragraph below the table, as after Enter at the end of the text.
    $shell->script("() => { const editor = document.querySelector('[data-path=\"tekst\"] [contenteditable]'); editor.focus(); const range = document.createRange(); range.selectNodeContents(editor.lastElementChild); range.collapse(false); getSelection().removeAllRanges(); getSelection().addRange(range); }");
    $shell->script(pasteInTable($html, 'Geplakt'));

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftOf($this->page, 'tekst')['values']['tekst'] ?? null)->toBe('<p>Kom langs.</p>'.TRAINING_TABLE.$pasted);

    $shell->assertNoJavaScriptErrors();
})->with([
    'Excel' => ['excel.html', '<table><tbody><tr><td>Openingstijden</td><td></td></tr><tr><td>Maandag</td><td>9:00 – 17:00</td></tr><tr><td>Zaterdag</td><td>Gesloten</td></tr></tbody></table>'],
    'Word' => ['word.html', '<p>Wat lid worden kost:</p><table><tbody><tr><td><strong>Groep</strong></td><td><strong>Per jaar</strong></td></tr><tr><td>Jeugd <em>tot 18 jaar</em></td><td>€ 120</td></tr><tr><td>Senioren</td><td></td></tr></tbody></table>'],
    'Google Sheets' => ['google-sheets.html', '<table><tbody><tr><td>Groep</td><td>Dag</td><td>Tijd</td></tr><tr><td>Jeugd</td><td>Dinsdag</td><td>18:30</td></tr><tr><td>Senioren</td><td>Donderdag</td><td>20:00</td></tr></tbody></table>'],
]);

it('pastes only words into a cell', function (): void {
    $shell = tableShell($this->page);

    $shell->script(caretInCell('19:00'));
    $shell->script(pasteInTable('<table><tr><td>19:30</td><td>tot</td></tr></table>', "19:30\ttot\n21:00"));

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftOf($this->page, 'tekst')['values']['tekst'] ?? null)->toBe('<p>Kom langs.</p><table><thead><tr><th>Dag</th><th>Tijd</th></tr></thead><tbody><tr><td>Dinsdag</td><td>19:30 tot 21:00</td></tr></tbody></table>');

    $shell->assertNoJavaScriptErrors();
});

it('works on a table in the large window too', function (): void {
    $shell = tableShell($this->page);

    $shell->click('[data-path="tekst"] [data-slot="expand"]');

    expect($shell->script(waitUntil("document.querySelector('[data-expand]').open")))->toBeTrue();

    $shell->script(caretInCell('Dag'));
    $shell->keys('[data-expand] [contenteditable]', 'Tab');

    expect($shell->script('() => '.cellOfCaret()))->toBe('Tijd')
        ->and($shell->script(waitUntil("! document.querySelector('[data-expand] [data-slot=\"table\"]').hidden")))->toBeTrue();

    $shell->click('[data-expand] [data-command="column-right"]');

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftOf($this->page, 'tekst')['values']['tekst'] ?? null)->toBe('<p>Kom langs.</p><table><thead><tr><th>Dag</th><th>Tijd</th><th></th></tr></thead><tbody><tr><td>Dinsdag</td><td>19:00</td><td></td></tr></tbody></table>')
        ->and($shell->script("() => document.querySelector('[data-expand]').open"))->toBeTrue();

    $shell->assertNoJavaScriptErrors();
});

it('puts a changed table back with Ongedaan maken', function (): void {
    $shell = tableShell($this->page);

    $shell->script(caretInCell('Dinsdag'));
    $shell->click('[data-path="tekst"] [data-command="table-remove"]');

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftOf($this->page, 'tekst')['values']['tekst'] ?? null)->toBe('<p>Kom langs.</p>');

    $shell->click('[data-slot="undo"]');

    expect($shell->script(waitUntil("document.querySelector('[data-path=\"tekst\"] [contenteditable] table') !== null")))->toBeTrue()
        ->and($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftOf($this->page, 'tekst')['values']['tekst'] ?? null)->toBe('<p>Kom langs.</p>'.TRAINING_TABLE);

    $shell->assertNoJavaScriptErrors();
});
