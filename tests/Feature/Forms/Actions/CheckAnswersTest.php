<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Forms\Actions\CheckAnswers;
use Made\CmsPackage\Forms\Data\AnswerRefusal;
use Made\CmsPackage\Forms\Enums\AnswerError;
use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormField;

/**
 * A form to book a room: naam (required), aantal (2 to 60), datum (from tomorrow) and waarvoor (a choice), in that
 * order, and a field it removed.
 */
function bookingForm(): Form
{
    $form = Form::factory()->create();
    FormField::factory()->for($form)->withKey('datum')->atPosition(2)->create(['kind' => FieldKind::Date, 'settings' => ['earliest' => 'tomorrow', 'latest' => null]]);
    FormField::factory()->for($form)->withKey('naam')->atPosition(0)->create(['required' => true]);
    FormField::factory()->for($form)->withKey('waarvoor')->atPosition(3)->create(['kind' => FieldKind::Choice, 'settings' => ['options' => ['Vergadering', 'Feest'], 'other' => true]]);
    FormField::factory()->for($form)->withKey('aantal')->atPosition(1)->create(['kind' => FieldKind::Number, 'settings' => ['min' => 2, 'max' => 60, 'unit' => 'personen', 'whole' => true]]);
    FormField::factory()->for($form)->withKey('telefoon')->atPosition(4)->removed()->create(['required' => true]);

    return $form;
}

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-03-10 14:00'));
});

it('takes the answers to the current fields of the form, tidied, in their order', function (): void {
    $checked = CheckAnswers::run(bookingForm(), [
        'waarvoor' => ['option' => '_other', 'other' => ' Bruiloft '],
        'datum' => '11-03-2027',
        'naam' => '  Jan de Vries ',
        'aantal' => '40',
        'telefoon' => '06 12345678',
        'iets-anders' => 'Wat een bot erbij stuurt',
    ]);

    expect($checked->answers)->toBe(['naam' => 'Jan de Vries', 'aantal' => 40, 'datum' => '2027-03-11', 'waarvoor' => ['other' => 'Bruiloft']])
        ->and($checked->refusals)->toBe([]);
});

it('keeps a field the visitor left empty as nothing', function (): void {
    $checked = CheckAnswers::run(bookingForm(), ['naam' => 'Jan']);

    expect($checked->answers)->toBe(['naam' => 'Jan', 'aantal' => null, 'datum' => null, 'waarvoor' => null]);
});

it('refuses each field that does not take its answer, and keeps the answers of the others', function (): void {
    $checked = CheckAnswers::run(bookingForm(), ['aantal' => '80', 'datum' => '2027-03-10', 'waarvoor' => 'Vergadering']);

    expect($checked->answers)->toBe(['waarvoor' => 'Vergadering'])
        ->and($checked->refusals)->toEqual([
            'naam' => new AnswerRefusal(AnswerError::Empty),
            'aantal' => new AnswerRefusal(AnswerError::OutOfRange, ['min' => 2, 'max' => 60]),
            'datum' => new AnswerRefusal(AnswerError::TooEarly, ['earliest' => 'tomorrow']),
        ]);
});

it('counts the days of a date from the day the visitor sends the form', function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-03-11 09:00'));

    $checked = CheckAnswers::run(bookingForm(), ['naam' => 'Jan', 'datum' => '2027-03-11']);

    expect($checked->refusals)->toEqual(['datum' => new AnswerRefusal(AnswerError::TooEarly, ['earliest' => 'tomorrow'])]);
});

it('takes nothing for a form without fields', function (): void {
    $checked = CheckAnswers::run(Form::factory()->create(), ['naam' => 'Jan']);

    expect([$checked->answers, $checked->refusals])->toBe([[], []]);
});
