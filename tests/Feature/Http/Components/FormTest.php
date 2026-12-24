<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Made\CmsPackage\Content\Data\EditMode;
use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormField;

/**
 * An open form with one field of every kind, the keys as the kinds.
 */
function formOfEveryKind(): Form
{
    $form = Form::factory()->open()->withKey('contact')->create();
    $settings = [
        'email' => ['confirm' => true],
        'long_text' => ['max_length' => 500, 'counter' => true],
        'number' => ['unit' => 'personen'],
        'choice' => ['options' => ['Ja', 'Nee'], 'other' => true],
        'choices' => ['options' => ['Maandag', 'Dinsdag']],
        'select' => ['options' => ['Rood', 'Blauw']],
    ];

    foreach (FieldKind::cases() as $position => $kind) {
        FormField::factory()->for($form)->withKey(str_replace('_', '-', $kind->value))->atPosition($position)->create([
            'kind' => $kind,
            'label' => 'Veld '.$kind->value,
            'help' => 'Uitleg '.$kind->value,
            'settings' => $kind->rules()->tidy($settings[$kind->value] ?? [], 'settings'),
        ]);
    }

    return $form;
}

/**
 * The document of a template, to look things up in.
 */
function formDocument(string $template = '<x-made-cms::form key="contact" />'): DOMXPath
{
    $document = new DOMDocument;
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.test()->blade($template).'</body>', LIBXML_NOERROR);

    return new DOMXPath($document);
}

it('renders a plain form that posts to the CMS', function (): void {
    formOfEveryKind();
    $form = formDocument('<x-made-cms::form key="contact" class="kader" data-test="ja" />')->query('//form')->item(0);

    expect($form->getAttribute('id'))->toBe('made-cms-form-contact')
        ->and($form->getAttribute('method'))->toBe('post')
        ->and($form->getAttribute('action'))->toBe('/made-cms/site/forms/contact')
        ->and($form->hasAttribute('novalidate'))->toBeTrue()
        ->and($form->getAttribute('class'))->toBe('made-cms-form kader')
        ->and($form->getAttribute('data-test'))->toBe('ja');
});

it('keeps its own id, which an answer goes back to', function (string $state): void {
    formOfEveryKind()->update(['state' => $state]);

    expect(formDocument('<x-made-cms::form key="contact" id="mijn-formulier" />')->query('//body/*')->item(0)->getAttribute('id'))->toBe('made-cms-form-contact');
})->with(['open', 'closed']);

it('puts a space between the attributes, also of what is chosen', function (): void {
    formOfEveryKind();
    Route::middleware('web')->get('/contact', fn (): string => Blade::render('<x-made-cms::form key="contact" />'));

    $this->post('/made-cms/site/forms/contact', ['_page' => '/contact', 'number' => 'veel', 'choice' => ['option' => 'Ja'], 'choices' => ['Maandag'], 'select' => 'Rood', 'checkbox' => '1']);
    $html = $this->get('/contact')->assertSee('checked', false)->assertSee('selected', false)->getContent();

    app()->instance(EditMode::class, EditMode::on());
    $html .= $this->blade('<x-made-cms::form key="contact" />');

    expect($html)->toContain('disabled')->not->toMatch('/="[^"]*"[a-z]/i');
});

it('gives every input a label and every reference an element, each id once', function (): void {
    formOfEveryKind();
    $page = formDocument('<x-made-cms::form key="contact" /><x-made-cms::form key="contact" place="voettekst" />');

    $ids = array_map(fn (DOMNode $node): string => $node->nodeValue, iterator_to_array($page->query('//@id')));
    expect($ids)->toBe(array_unique($ids));

    foreach ($page->query('//input[not(@type="hidden")] | //textarea | //select') as $input) {
        $labelled = $input->hasAttribute('aria-label') || $page->query('//label[@for="'.$input->getAttribute('id').'"]')->length === 1;
        expect($labelled)->toBeTrue($input->getAttribute('name').' has no label');
    }

    foreach ($page->query('//@aria-describedby') as $reference) {
        foreach (explode(' ', $reference->nodeValue) as $id) {
            expect($ids)->toContain($id);
        }
    }
});

it('names every input as the check of its kind reads it', function (): void {
    formOfEveryKind();
    $page = formDocument();

    $names = array_values(array_unique(array_map(fn (DOMNode $node): string => $node->nodeValue, iterator_to_array($page->query('//form//@name')))));

    expect($names)->toBe(['_token', '_page', '_place', 'short-text', 'long-text', 'email[address]', 'email[again]', 'phone', 'number', 'date', 'choice[option]', 'choice[other]', 'choices[]', 'select', 'checkbox']);
});

it('has a button to send it, and only a script when a field counts', function (): void {
    $form = formOfEveryKind();

    test()->blade('<x-made-cms::form key="contact" /><x-made-cms::form key="contact" place="voettekst" />')
        ->assertSeeInOrder(['<button type="submit" class="made-cms-form__submit"', '>Versturen</button>'], false)
        ->assertSeeInOrder(['Hoogstens 500 tekens.', 'personen']);

    expect(formDocument('<x-made-cms::form key="contact" /><x-made-cms::form key="contact" place="voettekst" />')->query('//script')->length)->toBe(1);

    FormField::query()->ofForm($form->id)->ofKind(FieldKind::LongText)->update(['removed_at' => now()]);

    expect(formDocument()->query('//script')->length)->toBe(0);
});

it('escapes what an editor wrote', function (): void {
    $form = Form::factory()->open()->withKey('contact')->create();
    FormField::factory()->for($form)->create(['label' => '<i>Naam</i>', 'help' => '<b>Uitleg</b>', 'settings' => ['placeholder' => '"><script>']]);

    test()->blade('<x-made-cms::form key="contact" />')->assertDontSee('<i>', false)->assertDontSee('<b>', false)->assertDontSee('"><script>', false);
});

it('renders nothing for a draft or a key no form has', function (): void {
    Form::factory()->withKey('concept')->create();

    expect(trim((string) test()->blade('<x-made-cms::form key="concept" /><x-made-cms::form key="bestaat-niet" />')))->toBe('');
});

it('sends nothing from the page an editor edits', function (): void {
    app()->instance(EditMode::class, EditMode::on());
    formOfEveryKind();
    $page = formDocument();

    expect($page->query('//form')->item(0)->hasAttribute('action'))->toBeFalse()
        ->and($page->query('//form')->item(0)->hasAttribute('method'))->toBeFalse()
        ->and($page->query('//button[@disabled]')->length)->toBe(1)
        ->and($page->query('//input[@type="hidden"]')->length)->toBe(0);
});
