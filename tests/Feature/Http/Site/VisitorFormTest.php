<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Made\CmsPackage\Content\Actions\ResolveLink;
use Made\CmsPackage\Content\Data\EditMode;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormField;
use Made\CmsPackage\Http\Site\VisitorForm;

/**
 * The one field of an open form, as a page in Vue or React gets it.
 *
 * @param  array<string, mixed>  $settings
 * @param  array<string, mixed>  $attributes
 * @return array<string, mixed>
 */
function visitorField(FieldKind $kind, array $settings = [], array $attributes = []): array
{
    $form = Form::factory()->open()->withKey('contact')->create();
    FormField::factory()->for($form)->withKey('veld')->create(['kind' => $kind, 'label' => 'Veld', 'settings' => $kind->rules()->tidy($settings, 'settings'), ...$attributes]);

    return VisitorForm::find('contact')->toArray()['fields'][0];
}

it('gives a site what it needs to draw the form itself', function (): void {
    $form = Form::factory()->open()->withKey('contact')->create();
    FormField::factory()->for($form)->withKey('naam')->create(['label' => 'Naam', 'help' => 'Zoals op je pas']);

    $shown = VisitorForm::find('contact', place: 'voettekst');

    expect($shown->toArray())->toBe([
        'id' => 'made-cms-form-contact--voettekst',
        'key' => 'contact',
        'place' => 'voettekst',
        'state' => 'open',
        'action' => '/made-cms/site/forms/contact',
        'hidden' => ['_token' => '', '_page' => '/', '_place' => 'voettekst'],
        'novalidate' => true,
        'submit' => 'Versturen',
        'notice' => null,
        'thanks' => null,
        'closed' => null,
        'fields' => [[
            'key' => 'naam',
            'kind' => 'short_text',
            'label' => 'Naam',
            'optional' => '(niet verplicht)',
            'help' => 'Zoals op je pas',
            'message' => null,
            'focus' => false,
            'id' => 'made-cms-field-contact--voettekst--naam',
            'name' => 'naam',
            'value' => null,
            'attributes' => ['type' => 'text', 'maxlength' => 255, 'aria-describedby' => 'made-cms-field-contact--voettekst--naam_help'],
            'group' => null,
            'options' => [],
            'placeholder' => null,
            'again' => null,
            'other' => null,
            'unit' => null,
            'counter' => null,
            'link' => null,
            'ids' => [
                'message' => 'made-cms-field-contact--voettekst--naam_message',
                'help' => 'made-cms-field-contact--voettekst--naam_help',
                'counter' => 'made-cms-field-contact--voettekst--naam_counter',
            ],
        ]],
    ])->and(json_encode($shown))->toBe(json_encode($shown->toArray()));
});

it('says nothing after the label of a required field', function (): void {
    expect(visitorField(FieldKind::ShortText, attributes: ['required' => true]))->optional->toBeNull()->attributes->toMatchArray(['required' => true]);
});

it('asks an address twice', function (): void {
    expect(visitorField(FieldKind::Email, ['confirm' => true], ['required' => true]))
        ->name->toBe('veld[address]')
        ->again->toBe([
            'id' => 'made-cms-field-contact--veld_again',
            'name' => 'veld[again]',
            'label' => 'Veld, nog een keer',
            'value' => null,
            'message' => null,
            'attributes' => ['type' => 'email', 'maxlength' => 254, 'autocomplete' => 'email', 'required' => true],
        ]);
});

it('gives the options of a choice, with something else', function (): void {
    expect(visitorField(FieldKind::Choice, ['options' => ['Een vraag', 'Een offerte'], 'other' => true], ['required' => true]))
        ->name->toBe('veld[option]')
        ->attributes->toBe(['type' => 'radio', 'required' => true])
        ->group->toBe(['role' => 'radiogroup'])
        ->options->toBe([
            ['id' => 'made-cms-field-contact--veld', 'value' => 'Een vraag', 'label' => 'Een vraag', 'chosen' => false],
            ['id' => 'made-cms-field-contact--veld_2', 'value' => 'Een offerte', 'label' => 'Een offerte', 'chosen' => false],
            ['id' => 'made-cms-field-contact--veld_3', 'value' => '_other', 'label' => 'Anders, namelijk', 'chosen' => false],
        ])
        ->other->toBe([
            'id' => 'made-cms-field-contact--veld_other',
            'name' => 'veld[other]',
            'label' => 'Anders, namelijk',
            'value' => null,
            'attributes' => ['type' => 'text', 'maxlength' => 255],
        ]);
});

it('gives the options of a choice without something else, of choices and of a select', function (FieldKind $kind, array $settings, string $name, array $attributes, ?array $group, ?string $placeholder): void {
    expect(visitorField($kind, ['options' => ['Ja', 'Nee'], ...$settings], ['help' => 'Kies maar']))
        ->name->toBe($name)
        ->attributes->toBe($attributes)
        ->group->toBe($group)
        ->placeholder->toBe($placeholder)
        ->other->toBeNull()
        ->options->toHaveCount(2);
})->with([
    'a choice' => [FieldKind::Choice, [], 'veld', ['type' => 'radio'], ['role' => 'radiogroup', 'aria-describedby' => 'made-cms-field-contact--veld_help'], null],
    'choices' => [FieldKind::Choices, [], 'veld[]', ['type' => 'checkbox'], ['aria-describedby' => 'made-cms-field-contact--veld_help'], null],
    'a select' => [FieldKind::Select, [], 'veld', ['aria-describedby' => 'made-cms-field-contact--veld_help'], null, 'Maak een keuze'],
    'a select with a text of its own' => [FieldKind::Select, ['placeholder' => 'Kies je klasse'], 'veld', ['aria-describedby' => 'made-cms-field-contact--veld_help'], null, 'Kies je klasse'],
]);

it('counts a long text towards the limit of the editor, also without a script', function (): void {
    expect(visitorField(FieldKind::LongText, ['max_length' => 1500, 'counter' => true]))
        ->attributes->toMatchArray(['maxlength' => 1500, 'aria-describedby' => 'made-cms-field-contact--veld_counter'])
        ->counter->toBe(['max' => 1500, 'limit' => 'Hoogstens 1500 tekens.', 'text' => ':count van 1500 tekens']);
});

it('gives the word after a number', function (): void {
    expect(visitorField(FieldKind::Number, ['unit' => 'personen']))->unit->toBe('personen');
});

it('links the text of a checkbox to a page in a new tab, while a visitor can open it', function (): void {
    $page = Page::factory()->published()->at('/privacy')->create();
    $link = ResolveLink::run(LinkTarget::page($page->id));

    expect(visitorField(FieldKind::Checkbox, ['link' => $link->id]))
        ->attributes->toBe(['type' => 'checkbox'])
        ->value->toBeFalse()
        ->link->toBe(['href' => '/privacy', 'text' => '(lees meer)', 'target' => '_blank', 'rel' => 'noopener']);

    $page->update(['status' => 'draft', 'published_at' => null]);

    expect(VisitorForm::find('contact')->toArray()['fields'][0]['link'])->toBeNull();
});

it('opens the link of a checkbox as its destination says, always in a new tab', function (): void {
    $link = Link::factory()->create(['url' => 'https://example.org/huisregels', 'new_tab' => false, 'nofollow' => true]);

    expect(visitorField(FieldKind::Checkbox, ['link' => $link->id]))
        ->link->toBe(['href' => 'https://example.org/huisregels', 'text' => '(lees meer)', 'target' => '_blank', 'rel' => 'noopener nofollow']);
});

it('goes back to the page it stands in when only a part of that page is drawn again', function (array $headers, string $page): void {
    Form::factory()->open()->withKey('contact')->create();
    Route::middleware('web')->get('/contact', fn (): string => 'contact');
    // As a Livewire component does: a post to an address of its own that nobody can open.
    Route::middleware('web')->post('/livewire/update', fn (): array => VisitorForm::find('contact')->hidden);

    $this->get('/contact?les=judo');

    $this->post('/livewire/update', [], $headers)->assertJsonPath('_page', $page);
})->with([
    'the page the browser names' => [['Referer' => 'http://localhost/lessen?dag=maandag'], '/lessen?dag=maandag'],
    'the last page of the visitor' => [[], '/contact?les=judo'],
    'never one of another site' => [['Referer' => 'https://example.org/elders'], '/'],
]);

it('gives a closed form as a sentence', function (): void {
    Form::factory()->closed()->withKey('contact')->create();

    expect(VisitorForm::find('contact')->toArray())
        ->state->toBe('closed')
        ->action->toBeNull()
        ->hidden->toBe([])
        ->fields->toBe([])
        ->closed->toBe(['text' => 'Dit formulier is gesloten.', 'answers' => []]);
});

it('gives a visitor no draft and no form that is not there', function (): void {
    Form::factory()->withKey('concept')->create();

    expect(VisitorForm::find('concept'))->toBeNull()->and(VisitorForm::find('bestaat-niet'))->toBeNull();
});

it('shows an editor who edits the page a draft and an open form that send nothing', function (string $state): void {
    app()->instance(EditMode::class, EditMode::on());
    $form = Form::factory()->withKey('contact')->create(['state' => $state]);
    FormField::factory()->for($form)->create();

    expect(VisitorForm::find('contact')->toArray())->state->toBe($state)->action->toBeNull()->hidden->toBe([])->fields->toHaveCount(1);
})->with(['draft', 'open']);

it('refuses a place that cannot be part of an id', function (string $place): void {
    expect(fn () => VisitorForm::find('contact', $place))->toThrow(InvalidArgumentException::class);
})->with(['', 'twee woorden', 'voet_tekst', '"><script>', str_repeat('a', 65)]);

it('reads in the language of the site', function (): void {
    app()->setLocale('en');

    expect(visitorField(FieldKind::ShortText))->optional->toBe('(optional)');
});
