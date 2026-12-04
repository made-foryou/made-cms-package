<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Page;

const KAART_DINSDAG = '4c7e9a1b-5f6a-4b8c-9d3e-2a4b6c8d0e1f';

beforeEach(function (): void {
    useWorkbenchSite();

    $this->page = Page::factory()->published()->at('/')->withStrips([
        storedStrip('hero', ['kop' => 'Welkom bij de club', 'intro' => '<p>Wij spelen tafeltennis.</p>'], id: 'hero'),
        storedStrip('cards', ['kop' => 'Wat we doen', 'kaarten' => [['id' => KAART_DINSDAG, 'titel' => 'Trainen', 'tekst' => 'Elke dinsdag.']]], id: 'cards'),
    ])->create(['title' => 'Home']);

    $this->actingAs(Editor::factory()->create(), 'made-cms');
});

/**
 * The edit shell with the strip Hero chosen and its rich text field in the large window.
 */
function enlargedIntro(Page $page): mixed
{
    $shell = openStrip($page, 'hero', "document.querySelector('[data-path=\"intro\"] [contenteditable]')?.textContent === 'Wij spelen tafeltennis.'");

    $shell->click('[data-path="intro"] [data-slot="expand"]');

    expect($shell->script(waitUntil("document.querySelector('[data-expand]').open")))->toBeTrue();

    return $shell;
}

const TOO_LONG = 'Intro mag niet langer zijn dan 65535 tekens.';

/**
 * A script that fills a rich text field with more than it takes, as an editor who pastes a whole document.
 */
function tooLong(string $editor): string
{
    $selector = json_encode($editor, JSON_THROW_ON_ERROR);

    return "() => { const editor = document.querySelector({$selector}); editor.focus(); editor.innerHTML = '<p>' + 'a'.repeat(65540) + '</p>'; editor.dispatchEvent(new InputEvent('input', { bubbles: true })); }";
}

/**
 * A JavaScript condition: the window is closed and back in its place, and the field holds its parts again.
 */
function shrunk(string $path, string $part): string
{
    return "! document.querySelector('[data-expand]').open"
        ." && document.querySelector('[data-edit-shell] > dialog[data-expand]') !== null"
        ." && document.querySelector('[data-path=\"{$path}\"] > {$part}') !== null"
        ." && document.querySelector('[data-path=\"{$path}\"] > [data-slot=\"error\"]') !== null";
}

it('opens a rich text field in a large window above the shell, with its name and place, as the same field', function (): void {
    $shell = enlargedIntro($this->page);

    expect($shell->script("() => document.querySelector('[data-expand]').matches(':modal')"))->toBeTrue()
        ->and($shell->script("() => document.querySelector('[data-slot=\"expand-title\"]').textContent"))->toBe('Intro')
        ->and($shell->script("() => document.querySelector('[data-slot=\"expand-place\"]').textContent"))->toBe('Hero')
        // The window hangs in the field, so the text, its hint and its error never leave it.
        ->and($shell->script("() => document.querySelector('[data-path=\"intro\"] [data-expand] [data-slot=\"expand-body\"] > .opmaak [contenteditable]') !== null"))->toBeTrue()
        ->and($shell->script("() => document.querySelector('[data-expand] [data-slot=\"expand-body\"] > [data-slot=\"hint\"]').textContent"))->toBe('Twee zinnen is genoeg.')
        ->and($shell->script("() => document.activeElement === document.querySelector('[data-expand] [contenteditable]')"))->toBeTrue();

    $shell->assertNoJavaScriptErrors();
});

it('closes the window and gives the focus back to its button', function (string $action, string $target): void {
    $shell = enlargedIntro($this->page);

    match ($action) {
        'click' => $shell->click($target),
        'keys' => $shell->keys('[data-expand] [contenteditable]', $target),
        'script' => $shell->script($target),
    };

    expect($shell->script(waitUntil(shrunk('intro', '.opmaak'))))->toBeTrue()
        ->and($shell->script(waitUntil("document.activeElement === document.querySelector('[data-path=\"intro\"] [data-slot=\"expand\"]')")))->toBeTrue()
        ->and($shell->script("() => document.querySelector('[data-path=\"intro\"] [contenteditable]').textContent"))->toBe('Wij spelen tafeltennis.');

    $shell->assertNoJavaScriptErrors();
})->with([
    'Klaar' => ['click', '[data-slot="expand-done"]'],
    'its cross' => ['click', '[data-slot="expand-close"]'],
    'Escape' => ['keys', 'Escape'],
    'a click beside it' => ['script', "() => { const dialog = document.querySelector('[data-expand]'); const at = { bubbles: true, button: 0, clientX: 4, clientY: 4 }; dialog.dispatchEvent(new PointerEvent('pointerdown', at)); dialog.dispatchEvent(new MouseEvent('click', at)); }"],
]);

it('stays open when a selection that started in the window ends beside it', function (): void {
    $shell = enlargedIntro($this->page);

    $shell->script("() => { const dialog = document.querySelector('[data-expand]'); const box = dialog.getBoundingClientRect(); dialog.dispatchEvent(new PointerEvent('pointerdown', { bubbles: true, button: 0, clientX: box.left + box.width / 2, clientY: box.top + box.height / 2 })); dialog.dispatchEvent(new MouseEvent('click', { bubbles: true, button: 0, clientX: 4, clientY: 4 })); }");

    expect($shell->script(valueAfter("document.querySelector('[data-expand]').open")))->toBeTrue();

    $shell->assertNoJavaScriptErrors();
});

it('keeps the caret where it stood in the side panel', function (): void {
    $shell = openStrip($this->page, 'hero', "document.querySelector('[data-path=\"intro\"] [contenteditable]')?.textContent === 'Wij spelen tafeltennis.'");

    // The caret after "Wij spelen", as an editor leaves it before enlarging the field.
    $shell->script("() => { const editor = document.querySelector('[data-path=\"intro\"] [contenteditable]'); editor.focus(); const range = document.createRange(); range.setStart(editor.querySelector('p').firstChild, 10); range.collapse(true); getSelection().removeAllRanges(); getSelection().addRange(range); }");
    $shell->click('[data-path="intro"] [data-slot="expand"]');

    expect($shell->script(waitUntil("document.querySelector('[data-expand]').open")))->toBeTrue();

    $shell->script("() => document.execCommand('insertText', false, ' graag')");

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftOf($this->page, 'hero')['values']['intro'] ?? null)->toBe('<p>Wij spelen graag tafeltennis.</p>');

    $shell->assertNoJavaScriptErrors();
});

it('saves what the editor types in the window and shows it in the frame at once', function (): void {
    $shell = enlargedIntro($this->page);

    $shell->type('[data-expand] [contenteditable]', 'Wij trainen elke dinsdag.');

    expect($shell->script(waitUntil(siteInFrame()."?.querySelector('[data-cms-field=\"intro\"]')?.textContent === 'Wij trainen elke dinsdag.'")))->toBeTrue()
        ->and($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftOf($this->page, 'hero')['values']['intro'] ?? null)->toBe('<p>Wij trainen elke dinsdag.</p>');

    $shell->assertNoJavaScriptErrors();
});

it('shows a refusal the field has in the window and takes it away once the text is right', function (): void {
    $shell = openStrip($this->page, 'hero', "document.querySelector('[data-path=\"intro\"] [contenteditable]')?.textContent === 'Wij spelen tafeltennis.'");

    $shell->script(tooLong('[data-path="intro"] [contenteditable]'));
    // The panel tells a refusal once the editor leaves the field.
    $shell->click('[data-path="kop"] input');

    expect($shell->script(waitUntil("document.querySelector('[data-path=\"intro\"] > [data-slot=\"error\"]')?.textContent === '".TOO_LONG."'")))->toBeTrue();

    $shell->click('[data-path="intro"] [data-slot="expand"]');

    expect($shell->script(waitUntil("document.querySelector('[data-expand]').open")))->toBeTrue()
        ->and($shell->script("() => document.querySelector('[data-expand] [data-slot=\"expand-body\"] > [data-slot=\"error\"]').textContent"))->toBe(TOO_LONG)
        ->and($shell->script("() => document.querySelector('[data-expand] [contenteditable]').getAttribute('aria-invalid')"))->toBe('true');

    $shell->type('[data-expand] [contenteditable]', 'Wij trainen elke dinsdag.');

    expect($shell->script(waitUntil("document.querySelector('[data-expand] [data-slot=\"error\"]').hidden && ! document.querySelector('[data-path=\"intro\"]').classList.contains('fout')")))->toBeTrue()
        ->and(draftOf($this->page, 'hero')['values']['intro'] ?? null)->toBe('<p>Wij trainen elke dinsdag.</p>');

    $shell->assertNoJavaScriptErrors();
});

it('tells a refusal made in the window once it closes, as leaving the field in the panel does', function (): void {
    $shell = enlargedIntro($this->page);

    $shell->script(tooLong('[data-expand] [contenteditable]'));
    $shell->click('[data-slot="expand-done"]');

    expect($shell->script(waitUntil(shrunk('intro', '.opmaak'))))->toBeTrue()
        ->and($shell->script(waitUntil("document.querySelector('[data-path=\"intro\"] > [data-slot=\"error\"]')?.textContent === '".TOO_LONG."'")))->toBeTrue()
        ->and($shell->script("() => document.querySelector('[data-path=\"intro\"] [contenteditable]').getAttribute('aria-invalid')"))->toBe('true');

    $shell->assertNoJavaScriptErrors();
});

it('makes a link in the window, where Escape closes only the form of the link', function (): void {
    $shell = enlargedIntro($this->page);
    $selectAll = "() => { const editor = document.querySelector('[data-expand] [contenteditable]'); editor.focus(); const range = document.createRange(); range.selectNodeContents(editor); getSelection().removeAllRanges(); getSelection().addRange(range); }";

    $shell->script($selectAll);
    $shell->click('[data-expand] [data-command="link"]');
    $shell->keys('[data-expand] [data-slot="link-input"]', 'Escape');

    expect($shell->script(valueAfter("document.querySelector('[data-expand]').open && document.querySelector('[data-expand] [data-slot=\"link\"]').hidden")))->toBeTrue();

    $shell->script($selectAll);
    $shell->click('[data-expand] [data-command="link"]');
    $shell->script("() => { document.querySelector('[data-expand] [data-slot=\"link-input\"]').value = '/lid-worden'; }");
    $shell->click('[data-expand] [data-command="link-apply"]');
    $shell->click('[data-slot="expand-done"]');

    expect($shell->script(waitUntil(shrunk('intro', '.opmaak'))))->toBeTrue()
        ->and($shell->script("() => document.querySelector('[data-path=\"intro\"] [contenteditable] a')?.getAttribute('href') ?? null"))->toBe('/lid-worden')
        ->and($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftOf($this->page, 'hero')['values']['intro'] ?? null)->toBe('<p><a href="/lid-worden">Wij spelen tafeltennis.</a></p>');

    $shell->assertNoJavaScriptErrors();
});

it('closes an open form of a link before it enlarges the field', function (): void {
    $shell = openStrip($this->page, 'hero', "document.querySelector('[data-path=\"intro\"] [contenteditable]')?.textContent === 'Wij spelen tafeltennis.'");

    $shell->script("() => { const editor = document.querySelector('[data-path=\"intro\"] [contenteditable]'); editor.focus(); const range = document.createRange(); range.selectNodeContents(editor); getSelection().removeAllRanges(); getSelection().addRange(range); }");
    $shell->click('[data-path="intro"] [data-command="link"]');

    expect($shell->script("() => document.querySelector('[data-path=\"intro\"] [data-slot=\"link\"]').hidden"))->toBeFalse();

    $shell->click('[data-path="intro"] [data-slot="expand"]');

    expect($shell->script(waitUntil("document.querySelector('[data-expand]').open")))->toBeTrue()
        ->and($shell->script("() => document.querySelector('[data-expand] [data-slot=\"link\"]').hidden"))->toBeTrue()
        ->and($shell->script("() => document.querySelector('[data-expand] [contenteditable] a') === null"))->toBeTrue();

    $shell->assertNoJavaScriptErrors();
});

it('puts the text back with Ongedaan maken once the window closed', function (): void {
    $shell = enlargedIntro($this->page);

    $shell->type('[data-expand] [contenteditable]', 'Wij trainen elke dinsdag.');

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue();

    $shell->click('[data-slot="expand-done"]');

    expect($shell->script(waitUntil(shrunk('intro', '.opmaak'))))->toBeTrue();

    $shell->click('[data-slot="undo"]');

    expect($shell->script(waitUntil("document.querySelector('[data-path=\"intro\"] [contenteditable]')?.textContent === 'Wij spelen tafeltennis.'")))->toBeTrue()
        ->and($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftOf($this->page, 'hero')['values']['intro'] ?? null)->toBe('<p>Wij spelen tafeltennis.</p>');

    $shell->assertNoJavaScriptErrors();
});

it('enlarges a long text in an item of a list, and saves and shows what the editor types there', function (): void {
    $shell = openStrip($this->page, 'cards', "document.querySelectorAll('[data-path=\"kaarten\"] li').length === 1");

    $shell->click('[data-path="kaarten"] li:nth-child(1) [data-slot="edit"]');

    expect($shell->script(waitUntil("document.querySelector('[data-path=\"kaarten.0.tekst\"] textarea')?.value === 'Elke dinsdag.'")))->toBeTrue();

    $shell->click('[data-path="kaarten.0.tekst"] [data-slot="expand"]');

    expect($shell->script(waitUntil("document.querySelector('[data-expand]').open")))->toBeTrue()
        ->and($shell->script("() => document.querySelector('[data-slot=\"expand-title\"]').textContent"))->toBe('Tekst')
        ->and($shell->script("() => document.querySelector('[data-slot=\"expand-place\"]').textContent"))->toBe('Kaarten › Item 1')
        ->and($shell->script("() => document.activeElement === document.querySelector('[data-expand] textarea')"))->toBeTrue();

    $shell->type('[data-expand] textarea', 'Elke dinsdag en donderdag.');

    expect($shell->script(waitUntil(siteInFrame()."?.querySelector('[data-cms-field=\"tekst\"]')?.textContent === 'Elke dinsdag en donderdag.'")))->toBeTrue()
        ->and($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftOf($this->page, 'cards')['values']['kaarten'][0]['tekst'] ?? null)->toBe('Elke dinsdag en donderdag.');

    $shell->keys('[data-expand] textarea', 'Escape');

    expect($shell->script(waitUntil(shrunk('kaarten.0.tekst', 'textarea'))))->toBeTrue()
        ->and($shell->script("() => document.querySelector('[data-path=\"kaarten.0.tekst\"] textarea').value"))->toBe('Elke dinsdag en donderdag.');

    $shell->assertNoJavaScriptErrors();
});
