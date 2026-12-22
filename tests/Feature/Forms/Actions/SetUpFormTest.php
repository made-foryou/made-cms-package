<?php

declare(strict_types=1);

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\ResolveLink;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Forms\Actions\ChangeForm;
use Made\CmsPackage\Forms\Actions\SetUpForm;
use Made\CmsPackage\Forms\Data\FieldDefinition;
use Made\CmsPackage\Forms\Data\FormDefinition;
use Made\CmsPackage\Forms\Data\FormSetup;
use Made\CmsPackage\Forms\Enums\AfterSending;
use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Enums\FormDefinitionError;
use Made\CmsPackage\Forms\Enums\FormSetupOutcome;
use Made\CmsPackage\Forms\Enums\FormState;
use Made\CmsPackage\Forms\Enums\OpenFormRefusal;
use Made\CmsPackage\Forms\Exceptions\FormCannotOpen;
use Made\CmsPackage\Forms\Exceptions\InvalidFormDefinition;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormField;
use Made\CmsPackage\Forms\Models\FormSetupKey;
use Made\CmsPackage\Tests\Fixtures\Database\FormSeeder;

function contactSetup(bool $open = false, string $key = 'contact', ?string $mailTo = 'info@example.org'): FormSetup
{
    return new FormSetup($key, new FormDefinition('Contact', fields: [
        new FieldDefinition(FieldKind::ShortText, 'Je naam', key: 'naam', required: true),
        new FieldDefinition(FieldKind::Email, 'E-mailadres', key: 'email', required: true),
        new FieldDefinition(FieldKind::LongText, 'Bericht', key: 'bericht', required: true),
    ], mailTo: $mailTo), open: $open);
}

it('sets up a form as a draft with the keys the code gives, made by nobody', function (): void {
    $result = SetUpForm::run(contactSetup());

    expect($result->outcome)->toBe(FormSetupOutcome::Created)
        ->and($result->form?->only(['key', 'name', 'state', 'mail_to', 'created_by']))->toBe([
            'key' => 'contact',
            'name' => 'Contact',
            'state' => FormState::Draft,
            'mail_to' => 'info@example.org',
            'created_by' => null,
        ])
        ->and(FormField::query()->ofForm((int) $result->form?->id)->inOrder()->pluck('key')->all())->toBe(['naam', 'email', 'bericht'])
        ->and(FormSetupKey::query()->withKey('contact')->value('form_id'))->toBe($result->form?->id);
});

it('opens the form at once when the code asks for it', function (): void {
    $result = SetUpForm::run(contactSetup(open: true));

    expect($result->outcome)->toBe(FormSetupOutcome::Created)
        ->and($result->form?->fresh()?->state)->toBe(FormState::Open);
});

it('makes one form when it runs twice', function (): void {
    $first = SetUpForm::run(contactSetup(open: true));
    $second = SetUpForm::run(contactSetup(open: true));

    expect($second->outcome)->toBe(FormSetupOutcome::Existing)
        ->and($second->form?->id)->toBe($first->form?->id)
        ->and(Form::query()->count())->toBe(1)
        ->and(FormField::query()->count())->toBe(3)
        ->and(FormSetupKey::query()->count())->toBe(1);
});

it('leaves a form an editor changed meanwhile as the editor left it', function (): void {
    $form = SetUpForm::run(contactSetup())->form;
    $editor = Editor::factory()->create();

    ChangeForm::run($form, new FormDefinition('Stel je vraag', fields: [
        new FieldDefinition(FieldKind::ShortText, 'Naam', key: 'naam'),
        new FieldDefinition(FieldKind::Email, 'E-mail', key: 'email', required: true),
    ], mailTo: 'vragen@example.org'), $editor->id);

    $again = SetUpForm::run(contactSetup(open: true));

    expect($again->outcome)->toBe(FormSetupOutcome::Existing)
        ->and($again->form?->fresh()?->only(['name', 'state', 'mail_to', 'updated_by']))->toBe([
            'name' => 'Stel je vraag',
            'state' => FormState::Draft,
            'mail_to' => 'vragen@example.org',
            'updated_by' => $editor->id,
        ])
        ->and(FormField::query()->ofForm((int) $form?->id)->current()->inOrder()->pluck('label')->all())->toBe(['Naam', 'E-mail']);
});

it('never brings back a form an editor removed', function (): void {
    SetUpForm::run(contactSetup(open: true))->form?->delete();

    $again = SetUpForm::run(contactSetup(open: true));

    expect($again->outcome)->toBe(FormSetupOutcome::Removed)
        ->and($again->form)->toBeNull()
        ->and(Form::query()->count())->toBe(0)
        ->and(FormSetupKey::query()->removed()->keys())->toBe(['contact']);
});

it('counts a form an editor made with the key as there, and notes the key', function (): void {
    $form = Form::factory()->withKey('contact')->create(['name' => 'Contact van de redactie']);

    $result = SetUpForm::run(contactSetup(open: true));

    expect($result->outcome)->toBe(FormSetupOutcome::Existing)
        ->and($result->form?->id)->toBe($form->id)
        ->and($form->fresh()?->state)->toBe(FormState::Draft)
        ->and(FormSetupKey::query()->withKey('contact')->value('form_id'))->toBe($form->id);
});

it('ties the key to a form an editor made again after removing the first', function (): void {
    SetUpForm::run(contactSetup())->form?->delete();
    $form = Form::factory()->withKey('contact')->create();

    $result = SetUpForm::run(contactSetup());

    expect($result->outcome)->toBe(FormSetupOutcome::Existing)
        ->and($result->form?->id)->toBe($form->id)
        ->and(FormSetupKey::query()->withKey('contact')->value('form_id'))->toBe($form->id)
        ->and(FormSetupKey::query()->count())->toBe(1);
});

it('refuses to set up an open form that cannot open, and writes nothing', function (?string $default): void {
    config(['made-cms-package.forms.mail_to' => $default]);

    expect(fn () => SetUpForm::run(contactSetup(open: true, mailTo: null)))
        ->toThrow(fn (FormCannotOpen $refused) => expect($refused->refusals)->toBe([OpenFormRefusal::NoAddress])
            ->and($refused->getMessage())->toContain('[contact]')->toContain('MADE_CMS_FORMS_MAIL_TO'));

    expect(Form::query()->count())->toBe(0)
        ->and(FormField::query()->count())->toBe(0)
        ->and(FormSetupKey::query()->count())->toBe(0);
})->with(['no default address' => null, 'a default address that is no address' => 'info@']);

it('sets up a draft without an address, as a draft need not open', function (): void {
    config(['made-cms-package.forms.mail_to' => null]);

    expect(SetUpForm::run(contactSetup(mailTo: null))->outcome)->toBe(FormSetupOutcome::Created);
});

it('refuses a definition it cannot take, names the form and the field, and writes nothing', function (): void {
    $setup = new FormSetup('aanmelden', new FormDefinition('Aanmelden', fields: [
        new FieldDefinition(FieldKind::ShortText, 'Naam'),
        new FieldDefinition(FieldKind::Number, 'Aantal', settings: ['min' => 4, 'max' => 2]),
    ]), open: false);

    expect(fn () => SetUpForm::run($setup))
        ->toThrow(fn (InvalidFormDefinition $invalid) => expect([$invalid->path, $invalid->error])->toBe(['fields.1.settings.max', FormDefinitionError::RangeReversed])
            ->and($invalid->getMessage())->toContain('[aanmelden]')->toContain('[Aantal]'));

    expect(Form::query()->count())->toBe(0)
        ->and(FormSetupKey::query()->count())->toBe(0);
});

it('refuses a key the CMS would never make, and writes nothing', function (string $key): void {
    expect(fn () => SetUpForm::run(contactSetup(key: $key)))
        ->toThrow(fn (InvalidFormDefinition $invalid) => expect([$invalid->path, $invalid->error])->toBe(['key', FormDefinitionError::KeyInvalid]));

    expect(Form::query()->count())->toBe(0)
        ->and(FormSetupKey::query()->count())->toBe(0);
})->with(['Contact', 'neem contact op', '']);

it('leaves the form to a deploy that set it up at the same moment', function (): void {
    // The other deploy makes the form right after this one looked for it: the unique key decides.
    $competing = null;
    DB::listen(function (QueryExecuted $query) use (&$competing): void {
        if ($competing === null && str_contains($query->sql, 'cms_forms') && str_starts_with(strtolower($query->sql), 'select')) {
            $competing = Form::factory()->withKey('contact')->create();
        }
    });

    $result = SetUpForm::run(contactSetup(open: true));

    expect($result->outcome)->toBe(FormSetupOutcome::Existing)
        ->and($result->form?->id)->toBe($competing?->id)
        ->and(Form::query()->count())->toBe(1)
        ->and(FormField::query()->count())->toBe(0);
});

it('sets up a form from a seeder the deploy runs after migrate, every time', function (): void {
    config(['made-cms-package.forms.mail_to' => 'info@example.org']);

    $this->artisan('db:seed', ['--class' => FormSeeder::class, '--force' => true])->assertSuccessful();
    ChangeForm::run(Form::query()->withKey('contact')->sole(), new FormDefinition('Vragen', fields: [new FieldDefinition(FieldKind::Email, 'E-mailadres', key: 'e-mailadres')]));
    $this->artisan('db:seed', ['--class' => FormSeeder::class, '--force' => true])->assertSuccessful();

    expect(Form::query()->pluck('name', 'key')->all())->toBe(['contact' => 'Vragen']);
});

it('stops the deploy when the seeder asks to open a form that cannot', function (): void {
    config(['made-cms-package.forms.mail_to' => null]);

    expect(fn () => Artisan::call('db:seed', ['--class' => FormSeeder::class, '--force' => true]))->toThrow(FormCannotOpen::class);
});

it('sends a visitor to a page the seeder looks up', function (): void {
    $page = Page::factory()->published()->at('/bedankt')->create();
    $thanks = ResolveLink::run(LinkTarget::page(Page::query()->atPath(PagePath::fromString('/bedankt'))->sole()->id));

    $form = SetUpForm::run(new FormSetup('contact', new FormDefinition(
        'Contact',
        fields: [new FieldDefinition(FieldKind::Email, 'E-mailadres')],
        mailTo: 'info@example.org',
        afterSending: AfterSending::Page,
        thanksLinkId: $thanks?->id,
    ), open: true))->form;

    expect(Link::query()->whereKey($form?->thanks_link_id)->value('page_id'))->toBe($page->id);
});
