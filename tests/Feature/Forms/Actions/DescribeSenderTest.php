<?php

declare(strict_types=1);

use Made\CmsPackage\Forms\Actions\DescribeSender;
use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Enums\ShortTextContent;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormField;

function senderField(Form $form, string $key, FieldKind $kind, ?ShortTextContent $content = null, int $position = 0): FormField
{
    return FormField::factory()->for($form)->withKey($key)->atPosition($position)->create([
        'kind' => $kind,
        'settings' => $content === null ? [] : ['content' => $content->value],
    ]);
}

it('names the sender by the field that holds the name and reaches them at the first e-mail address', function (): void {
    $form = Form::factory()->create();
    senderField($form, 'onderwerp', FieldKind::ShortText, ShortTextContent::Free, 0);
    senderField($form, 'naam', FieldKind::ShortText, ShortTextContent::Name, 1);
    senderField($form, 'e-mailadres', FieldKind::Email, position: 2);
    senderField($form, 'tweede-adres', FieldKind::Email, position: 3);

    $sender = DescribeSender::run($form, ['onderwerp' => 'Zaalhuur', 'naam' => 'R. Bakker', 'e-mailadres' => 'r.bakker@example.com', 'tweede-adres' => 'ander@example.com']);

    expect($sender->name)->toBe('R. Bakker')
        ->and($sender->email)->toBe('r.bakker@example.com');
});

it('knows no name and no address when the form has no such field or the visitor left it empty', function (): void {
    $form = Form::factory()->create();
    senderField($form, 'naam', FieldKind::ShortText, ShortTextContent::Name);
    senderField($form, 'e-mailadres', FieldKind::Email, position: 1);
    senderField($form, 'bericht', FieldKind::LongText, position: 2);

    $sender = DescribeSender::run($form, ['naam' => null, 'e-mailadres' => null, 'bericht' => 'Hallo']);

    expect($sender->name)->toBeNull()
        ->and($sender->email)->toBeNull();
});

it('names the sender by the given and the family name when no field holds the whole name', function (): void {
    $form = Form::factory()->create();
    senderField($form, 'achternaam', FieldKind::ShortText, ShortTextContent::FamilyName, 1);
    senderField($form, 'voornaam', FieldKind::ShortText, ShortTextContent::GivenName, 0);

    expect(DescribeSender::run($form, ['voornaam' => 'Marleen', 'achternaam' => 'Visser'])->name)->toBe('Marleen Visser')
        ->and(DescribeSender::run($form, ['voornaam' => 'Marleen', 'achternaam' => null])->name)->toBe('Marleen');
});

it('still describes the sender by a field removed after the submission came in', function (): void {
    $form = Form::factory()->create();
    senderField($form, 'naam', FieldKind::ShortText, ShortTextContent::Name)->update(['removed_at' => now()]);
    senderField($form, 'e-mailadres', FieldKind::Email, position: 1)->update(['removed_at' => now()]);

    $sender = DescribeSender::run($form, ['naam' => 'R. Bakker', 'e-mailadres' => 'r.bakker@example.com']);

    expect($sender->name)->toBe('R. Bakker')
        ->and($sender->email)->toBe('r.bakker@example.com');
});

it('gives the name as one short line, fit for the subject of a mail', function (): void {
    $form = Form::factory()->create();
    senderField($form, 'naam', FieldKind::ShortText, ShortTextContent::Name);

    expect(DescribeSender::run($form, ['naam' => "R.\r\nBcc: iemand@example.com\tBakker"])->name)->toBe('R. Bcc: iemand@example.com Bakker')
        ->and(DescribeSender::run($form, ['naam' => str_repeat('a', 100)])->name)->toBe(str_repeat('a', DescribeSender::NAME_MAX_LENGTH - 1).'…');
});

it('never reaches the sender at something that is no e-mail address', function (): void {
    $form = Form::factory()->create();
    senderField($form, 'e-mailadres', FieldKind::Email);

    expect(DescribeSender::run($form, ['e-mailadres' => "r.bakker@example.com\r\nBcc: iemand@example.com"])->email)->toBeNull()
        ->and(DescribeSender::run($form, ['e-mailadres' => ['r.bakker@example.com']])->email)->toBeNull();
});
