<?php

declare(strict_types=1);

use Made\CmsPackage\Forms\Actions\CheckFormDefinition;
use Made\CmsPackage\Forms\Data\FieldDefinition;
use Made\CmsPackage\Forms\Data\FormDefinition;
use Made\CmsPackage\Forms\Enums\AfterSending;
use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Enums\FormDefinitionError;
use Made\CmsPackage\Forms\Exceptions\InvalidFormDefinition;

it('tidies a definition: text without the spaces around it, and empty text as none', function (): void {
    $checked = CheckFormDefinition::run(new FormDefinition(
        name: '  Contact  ',
        fields: [
            new FieldDefinition(FieldKind::ShortText, ' Naam ', help: '  '),
            new FieldDefinition(FieldKind::LongText, 'Bericht', key: ' bericht ', help: ' Waar gaat het over? ', required: true, settings: ['rows' => 'large']),
        ],
        purpose: ' ',
        mailTo: ' info@example.org ',
        confirms: false,
        afterSending: AfterSending::Page,
        thanksMessage: '',
        thanksLinkId: 12,
    ));

    expect($checked)->toEqual(new FormDefinition(
        name: 'Contact',
        fields: [
            new FieldDefinition(FieldKind::ShortText, 'Naam', settings: ['content' => 'free', 'placeholder' => null, 'max_length' => null]),
            new FieldDefinition(FieldKind::LongText, 'Bericht', key: 'bericht', help: 'Waar gaat het over?', required: true, settings: ['rows' => 'large', 'max_length' => null, 'counter' => false]),
        ],
        purpose: null,
        mailTo: 'info@example.org',
        confirms: false,
        afterSending: AfterSending::Page,
        thanksMessage: null,
        thanksLinkId: 12,
    ));
});

it('keeps the lines of a thank-you text', function (): void {
    $checked = CheckFormDefinition::run(new FormDefinition('Contact', thanksMessage: "Bedankt!\n\nTot snel."));

    expect($checked->thanksMessage)->toBe("Bedankt!\n\nTot snel.");
});

it('counts a line break of a browser as one character, as the browser does', function (string $break): void {
    // 20 lines, 1000 characters in the field.
    $lines = [...array_fill(0, 19, str_repeat('a', 49)), str_repeat('a', 50)];

    $checked = CheckFormDefinition::run(new FormDefinition('Contact', thanksMessage: implode($break, $lines)));

    expect($checked->thanksMessage)->toBe(implode("\n", $lines))
        ->and(mb_strlen((string) $checked->thanksMessage))->toBe(CheckFormDefinition::THANKS_MAX_LENGTH);
})->with(['as it sends it' => "\r\n", 'a return alone' => "\r", 'a newline' => "\n"]);

it('takes the longest text each part holds', function (): void {
    $definition = new FormDefinition(
        name: str_repeat('n', 100),
        fields: [new FieldDefinition(FieldKind::ShortText, str_repeat('é', 255), help: str_repeat('h', 500), settings: ['content' => 'free', 'placeholder' => null, 'max_length' => 255])],
        purpose: str_repeat('p', 255),
        mailTo: str_repeat('a', 64).'@'.str_repeat('b', 63).'.'.str_repeat('c', 63).'.example.org',
        thanksMessage: str_repeat('t', 1000),
    );

    expect(CheckFormDefinition::run($definition))->toEqual($definition);
});

it('refuses a definition it cannot take, and says where', function (FormDefinition $definition, string $path, FormDefinitionError $error): void {
    try {
        CheckFormDefinition::run($definition);
        $this->fail('The definition was taken.');
    } catch (InvalidFormDefinition $invalid) {
        expect($invalid->path)->toBe($path)
            ->and($invalid->error)->toBe($error);
    }
})->with([
    'no name' => [new FormDefinition('   '), 'name', FormDefinitionError::NameMissing],
    'a long name' => [new FormDefinition(str_repeat('n', 101)), 'name', FormDefinitionError::NameTooLong],
    'a long purpose' => [new FormDefinition('Contact', purpose: str_repeat('p', 256)), 'purpose', FormDefinitionError::PurposeTooLong],
    'no address' => [new FormDefinition('Contact', mailTo: 'info'), 'mailTo', FormDefinitionError::AddressInvalid],
    'a long address' => [new FormDefinition('Contact', mailTo: str_repeat('a', 64).'@'.str_repeat('b', 63).'.'.str_repeat('c', 63).'.'.str_repeat('d', 58).'.org'), 'mailTo', FormDefinitionError::AddressInvalid],
    'a long thank-you text' => [new FormDefinition('Contact', thanksMessage: str_repeat('t', 1001)), 'thanksMessage', FormDefinitionError::ThanksTooLong],
    'no label' => [new FormDefinition('Contact', fields: [new FieldDefinition(FieldKind::Email, 'E-mail'), new FieldDefinition(FieldKind::Email, ' ')]), 'fields.1.label', FormDefinitionError::LabelMissing],
    'a long label' => [new FormDefinition('Contact', fields: [new FieldDefinition(FieldKind::Email, str_repeat('l', 256))]), 'fields.0.label', FormDefinitionError::LabelTooLong],
    'a long explanation' => [new FormDefinition('Contact', fields: [new FieldDefinition(FieldKind::Email, 'E-mail', help: str_repeat('h', 501))]), 'fields.0.help', FormDefinitionError::HelpTooLong],
    'a setting its kind does not have' => [new FormDefinition('Contact', fields: [new FieldDefinition(FieldKind::Email, 'E-mail'), new FieldDefinition(FieldKind::Email, 'Ander adres', settings: ['rows' => 'large'])]), 'fields.1.settings.rows', FormDefinitionError::SettingUnknown],
    'a choice without options' => [new FormDefinition('Contact', fields: [new FieldDefinition(FieldKind::Choice, 'Waarvoor?')]), 'fields.0.settings.options', FormDefinitionError::OptionsMissing],
    'a key twice' => [new FormDefinition('Contact', fields: [new FieldDefinition(FieldKind::Email, 'E-mail', key: 'e-mail'), new FieldDefinition(FieldKind::Email, 'Ander adres', key: 'e-mail')]), 'fields.1.key', FormDefinitionError::KeyRepeated],
    'a key with a capital' => [new FormDefinition('Contact', fields: [new FieldDefinition(FieldKind::Email, 'E-mail', key: 'E-mail')]), 'fields.0.key', FormDefinitionError::KeyInvalid],
    'a key with a space' => [new FormDefinition('Contact', fields: [new FieldDefinition(FieldKind::Email, 'E-mail', key: 'e mail')]), 'fields.0.key', FormDefinitionError::KeyInvalid],
    'a key too long' => [new FormDefinition('Contact', fields: [new FieldDefinition(FieldKind::Email, 'E-mail', key: str_repeat('e', 61))]), 'fields.0.key', FormDefinitionError::KeyInvalid],
]);
