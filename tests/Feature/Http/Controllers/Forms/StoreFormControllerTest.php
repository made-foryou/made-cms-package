<?php

declare(strict_types=1);

use Illuminate\Testing\TestResponse;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Forms\Enums\AfterSending;
use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Enums\FormState;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormField;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost', 'made-cms-package.forms.mail_to' => 'info@example.org']);
    $this->editor = Editor::factory()->withRoles(Role::Webmaster)->create();
});

/**
 * Sends the steps of a new form as the browser does: every field, also of the part that was not chosen.
 *
 * @param  array<string, mixed>  $input
 */
function sendNewForm(array $input = []): TestResponse
{
    return test()->actingAs(test()->editor, 'made-cms')->from('/made-cms/forms/new')->post('made-cms/forms', [
        'name' => 'Zaalhuur aanvragen',
        'start' => 'question',
        'purpose' => '',
        'mail_to' => '',
        'confirms' => '1',
        'after_sending' => 'message',
        'thanks_message' => '',
        'thanks_page' => '',
        ...$input,
    ]);
}

/**
 * The refusal under a field, and that nothing was stored.
 */
function formRefusal(TestResponse $response, string $field): string
{
    $response->assertRedirect('/made-cms/forms/new')->assertSessionHasErrors($field);
    expect(Form::query()->count())->toBe(0);

    return session('errors')->first($field);
}

it('makes a draft of the steps, with the fields of the start in their order', function (string $start, array $expected): void {
    sendNewForm(['start' => $start])->assertRedirect('/made-cms/forms/new')->assertSessionHasNoErrors();

    $form = Form::query()->sole();
    $fields = FormField::query()->ofForm($form->id)->current()->inOrder()->get();

    expect($form)
        ->key->toBe('zaalhuur-aanvragen')
        ->name->toBe('Zaalhuur aanvragen')
        ->state->toBe(FormState::Draft)
        ->purpose->toBeNull()
        ->mail_to->toBeNull()
        ->confirms->toBeTrue()
        ->after_sending->toBe(AfterSending::Message)
        ->thanks_message->toBeNull()
        ->thanks_link_id->toBeNull()
        ->created_by->toBe($this->editor->id)
        ->and($fields->map(fn (FormField $field): array => [$field->key, $field->label, $field->kind, $field->required])->all())->toBe($expected);
})->with([
    'a question' => ['question', [
        ['naam', 'Naam', FieldKind::ShortText, true],
        ['e-mailadres', 'E-mailadres', FieldKind::Email, true],
        ['bericht', 'Bericht', FieldKind::LongText, true],
    ]],
    'a request' => ['application', [
        ['naam', 'Naam', FieldKind::ShortText, true],
        ['e-mailadres', 'E-mailadres', FieldKind::Email, true],
        ['telefoonnummer', 'Telefoonnummer', FieldKind::Phone, false],
        ['opmerking', 'Opmerking', FieldKind::LongText, false],
    ]],
]);

it('keeps what the editor wrote and chose', function (): void {
    sendNewForm([
        'purpose' => ' Om je aanvraag te beantwoorden. ',
        'mail_to' => 'zaal@example.org',
        'confirms' => '0',
        'thanks_message' => 'We bellen je.',
    ])->assertSessionHasNoErrors();

    expect(Form::query()->sole())
        ->purpose->toBe('Om je aanvraag te beantwoorden.')
        ->mail_to->toBe('zaal@example.org')
        ->confirms->toBeFalse()
        ->thanks_message->toBe('We bellen je.');
});

it('takes a thank-you text that fits its field, however the browser sends its line breaks', function (): void {
    $lines = array_fill(0, 20, str_repeat('a', 49));

    sendNewForm(['thanks_message' => implode("\r\n", $lines)])->assertSessionHasNoErrors();

    expect(Form::query()->sole()->thanks_message)->toBe(implode("\n", $lines));
});

it('sends a visitor to a page of the site, as a destination that follows the page, and drops the text not chosen', function (): void {
    $page = Page::factory()->at('/bedankt')->create();

    sendNewForm(['after_sending' => 'page', 'thanks_page' => (string) $page->id, 'thanks_message' => str_repeat('a', 1001)])->assertSessionHasNoErrors();

    $form = Form::query()->sole();
    expect($form->after_sending)->toBe(AfterSending::Page)
        ->and($form->thanks_message)->toBeNull()
        ->and(Link::query()->findOrFail($form->thanks_link_id))->kind->toBe(LinkKind::Page)->page_id->toBe($page->id);
});

it('leaves out the page when the editor chose the text after all', function (): void {
    sendNewForm(['thanks_page' => (string) Page::factory()->at('/bedankt')->create()->id])->assertSessionHasNoErrors();

    expect(Form::query()->sole()->thanks_link_id)->toBeNull()
        ->and(Link::query()->count())->toBe(0);
});

it('makes a second form of the same name under a key of its own', function (): void {
    sendNewForm();
    sendNewForm();

    expect(Form::query()->orderBy('id')->pluck('key')->all())->toBe(['zaalhuur-aanvragen', 'zaalhuur-aanvragen-2']);
});

it('refuses with a message under the field, and stores nothing', function (array $input, string $field, string $message): void {
    expect(formRefusal(sendNewForm($input), $field))->toBe($message);
})->with([
    'no name' => [['name' => ''], 'name', 'Geef het formulier eerst een naam. Daarna kun je verder.'],
    'a name of spaces' => [['name' => '   '], 'name', 'Geef het formulier eerst een naam. Daarna kun je verder.'],
    'a list for a name' => [['name' => ['a']], 'name', 'Geef het formulier eerst een naam. Daarna kun je verder.'],
    'a long name' => [['name' => str_repeat('a', 101)], 'name', 'Gebruik hoogstens 100 tekens.'],
    'no start' => [['start' => ''], 'start', 'Kies waarmee je begint.'],
    'another start' => [['start' => 'newsletter'], 'start', 'Kies waarmee je begint.'],
    'a long purpose' => [['purpose' => str_repeat('a', 256)], 'purpose', 'Gebruik hoogstens 255 tekens.'],
    'no address' => [['mail_to' => 'info@'], 'mail_to', 'Dit is geen e-mailadres waar mail heen kan.'],
    'nothing after sending' => [['after_sending' => ''], 'after_sending', 'Kies wat de bezoeker na het versturen ziet.'],
    'a long text' => [['thanks_message' => str_repeat('a', 1001)], 'thanks_message', 'Gebruik hoogstens 1000 tekens.'],
    'no page' => [['after_sending' => 'page'], 'thanks_page', 'Kies een pagina.'],
    'no number for a page' => [['after_sending' => 'page', 'thanks_page' => 'bedankt'], 'thanks_page', 'Kies een pagina.'],
]);

it('says at once that the address takes no mail and that the page is missing', function (): void {
    $response = sendNewForm(['mail_to' => 'info@localhost', 'after_sending' => 'page']);

    expect(formRefusal($response, 'mail_to'))->toBe('Dit is geen e-mailadres waar mail heen kan.')
        ->and(formRefusal($response, 'thanks_page'))->toBe('Kies een pagina.');
});

it('says at once that the address takes no mail and that the page is gone', function (): void {
    $response = sendNewForm(['mail_to' => 'info@localhost', 'after_sending' => 'page', 'thanks_page' => (string) missingId()]);

    expect(formRefusal($response, 'mail_to'))->toBe('Dit is geen e-mailadres waar mail heen kan.')
        ->and(formRefusal($response, 'thanks_page'))->toBe('Deze pagina bestaat niet meer. Kies een andere.');
});

it('stores no destination for the chosen page when it refuses something else', function (array $input, string $field, string $message): void {
    $page = Page::factory()->at('/bedankt')->create();

    expect(formRefusal(sendNewForm(['after_sending' => 'page', 'thanks_page' => (string) $page->id, ...$input]), $field))->toBe($message)
        ->and(Link::query()->count())->toBe(0);
})->with([
    'an address that takes no mail' => [['mail_to' => 'info@localhost'], 'mail_to', 'Dit is geen e-mailadres waar mail heen kan.'],
    'a long name' => [['name' => str_repeat('a', 101)], 'name', 'Gebruik hoogstens 100 tekens.'],
    'a long purpose' => [['purpose' => str_repeat('a', 256)], 'purpose', 'Gebruik hoogstens 255 tekens.'],
]);

it('forgets a page that is gone when the editor chose the text after all', function (): void {
    sendNewForm(['thanks_page' => (string) missingId()])->assertSessionHasNoErrors();

    expect(Form::query()->sole()->after_sending)->toBe(AfterSending::Message);
});

it('asks for an address when the site has no default one', function (): void {
    config(['made-cms-package.forms.mail_to' => null]);

    expect(formRefusal(sendNewForm(), 'mail_to'))->toBe('Vul een e-mailadres in. Je site heeft geen standaardadres.');

    sendNewForm(['mail_to' => 'zaal@example.org'])->assertSessionHasNoErrors();
});

it('refuses a page that is gone by now, or that has no address, and stores no destination', function (Closure $page): void {
    expect(formRefusal(sendNewForm(['after_sending' => 'page', 'thanks_page' => (string) $page()]), 'thanks_page'))
        ->toBe('Deze pagina bestaat niet meer. Kies een andere.')
        ->and(Link::query()->count())->toBe(0);
})->with([
    'never there' => fn (): int => missingId(),
    'in the bin' => function (): int {
        $page = Page::factory()->at('/bedankt')->create();
        $page->delete();

        return $page->id;
    },
    'without an address' => fn (): int => Page::factory()->create()->id,
]);

it('opens the steps again with everything the editor filled in, and the message at its field', function (): void {
    $page = Page::factory()->published()->at('/bedankt')->create(['title' => 'Bedankt']);
    sendNewForm([
        'start' => 'application',
        'purpose' => 'Om te bellen.',
        'mail_to' => 'zaal@',
        'confirms' => '0',
        'after_sending' => 'page',
        'thanks_page' => (string) $page->id,
        'thanks_message' => 'We bellen je.',
    ]);

    $html = (string) $this->get('made-cms/forms/new')->assertOk()->getContent();

    expect($html)
        ->toContain('name="name" value="Zaalhuur aanvragen"')
        ->toContain('<input type="radio" name="start" value="application" checked>')
        ->toContain('name="purpose" value="Om te bellen."')
        ->toContain('name="mail_to" value="zaal@"')
        ->toContain('<p class="veld-fout" id="made-cms-mail_to-fout">Dit is geen e-mailadres waar mail heen kan.</p>')
        ->toContain('id="made-cms-confirms" name="confirms" value="1" aria-describedby')
        ->toContain('<input type="radio" name="after_sending" value="page" checked>')
        ->toMatch('/<option value="'.$page->id.'" selected>/')
        ->toContain('>We bellen je.</textarea>');
});

it('says once that the form stands ready as a draft, and what happens with a submission', function (): void {
    sendNewForm(['name' => 'Vraag & antwoord', 'mail_to' => 'zaal@example.org']);
    $form = Form::query()->sole();

    $this->get('made-cms/forms/new')->assertOk()
        ->assertSee('<h1 id="made-cms-titel">Vraag &amp; antwoord staat klaar als concept.</h1>', false)
        ->assertSee('3 velden. Wat bezoekers insturen, gaat straks naar zaal@example.org. Bezoekers zien het formulier nog niet.')
        ->assertSee('<a class="knop" href="/made-cms/forms#made-cms-formulier-'.$form->id.'">Naar Formulieren</a>', false);

    $this->get('made-cms/forms/new')->assertOk()->assertSee('Wat voor formulier maak je?');
});

it('starts a new form when the one just made is gone', function (): void {
    sendNewForm();
    Form::query()->sole()->delete();

    $this->get('made-cms/forms/new')->assertOk()->assertSee('Wat voor formulier maak je?');
});

it('makes a form only for the roles that open the screen Formulieren', function (Role $role): void {
    $this->editor = Editor::factory()->withRoles($role)->create();

    sendNewForm()->assertForbidden();

    expect(Form::query()->count())->toBe(0);
})->with([Role::ContentManager, Role::SeoSpecialist, Role::Owner]);

it('makes no form for a guest', function (): void {
    $this->post('made-cms/forms', ['name' => 'Contact', 'start' => 'question'])->assertRedirect(route('made-cms-package.login'));

    expect(Form::query()->count())->toBe(0);
});
