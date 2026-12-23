<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Made\CmsPackage\Forms\Actions\ReceiveSubmission;
use Made\CmsPackage\Forms\Data\AnswerRefusal;
use Made\CmsPackage\Forms\Data\Submission;
use Made\CmsPackage\Forms\Enums\AnswerError;
use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Enums\FormState;
use Made\CmsPackage\Forms\Enums\ShortTextContent;
use Made\CmsPackage\Forms\Enums\SubmissionOutcome;
use Made\CmsPackage\Forms\Events\FormSubmitted;
use Made\CmsPackage\Forms\Exceptions\AnswersRefused;
use Made\CmsPackage\Forms\Exceptions\FormNotTakingSubmissions;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormField;
use Made\CmsPackage\Forms\Models\FormSubmission;
use Made\CmsPackage\Forms\Models\FormTally;

/**
 * An open contact form: naam (the name, required), e-mailadres and bericht, in that order.
 */
function receivingForm(bool $confirms = true): Form
{
    $form = Form::factory()->open()->withKey('contact')->create(['confirms' => $confirms]);
    FormField::factory()->for($form)->withKey('naam')->atPosition(0)->create(['required' => true, 'settings' => ['content' => ShortTextContent::Name->value]]);
    FormField::factory()->for($form)->withKey('e-mailadres')->atPosition(1)->create(['kind' => FieldKind::Email, 'settings' => []]);
    FormField::factory()->for($form)->withKey('bericht')->atPosition(2)->create(['kind' => FieldKind::LongText, 'settings' => []]);

    return $form;
}

/**
 * @param  array<string, mixed>  $sent
 */
function sendForm(Form $form, array $sent, ?string $page = '/contact', ?string $network = '192.0.2.10'): FormSubmission
{
    return ReceiveSubmission::run(new Submission($form, $sent, $page, $network));
}

/**
 * Whether each submission so far goes out with a confirmation, in the order they came in.
 *
 * @return list<bool>
 */
function confirmationsSoFar(): array
{
    return Event::dispatched(FormSubmitted::class)->map(fn (array $dispatched): bool => $dispatched[0]->confirms)->values()->all();
}

beforeEach(function (): void {
    Event::fake([FormSubmitted::class]);
});

it('keeps the checked answers with the page, ready to mail at once, and tells the site', function (): void {
    $this->freezeSecond();
    $form = receivingForm();

    $submission = sendForm($form, ['naam' => ' R. Bakker ', 'e-mailadres' => 'r.bakker@example.com', 'bericht' => 'Is de zaal vrij?', 'website' => 'van een bot']);

    expect($submission->fresh())
        ->form_id->toBe($form->id)
        ->answers->toBeStoredAs(['naam' => 'R. Bakker', 'e-mailadres' => 'r.bakker@example.com', 'bericht' => 'Is de zaal vrij?'])
        ->sent_from->toBe('/contact')
        ->attempts->toBe(0)
        ->next_attempt_at->toEqual(now()->toImmutable());

    Event::assertDispatched(FormSubmitted::class, fn (FormSubmitted $event): bool => $event->formId === $form->id
        && $event->formKey === 'contact'
        && $event->submissionId === $submission->id
        && $event->answers === ['naam' => 'R. Bakker', 'e-mailadres' => 'r.bakker@example.com', 'bericht' => 'Is de zaal vrij?']
        && $event->confirms === true);
});

it('counts what comes in per form and day, and nothing it refuses', function (): void {
    $this->travelTo('2026-12-22 23:59:00');
    $form = receivingForm();
    sendForm($form, ['naam' => 'R. Bakker']);
    sendForm($form, ['naam' => 'S. de Boer']);
    expect(fn () => sendForm($form, ['naam' => '']))->toThrow(AnswersRefused::class);

    $this->travelTo('2026-12-23 00:01:00');
    sendForm($form, ['naam' => 'T. Visser']);

    expect(FormTally::query()->orderBy('day')->get()->map(fn (FormTally $tally): array => [$tally->form_id, $tally->day, $tally->outcome, $tally->count, $tally->last_at->toDateTimeString()])->all())->toBe([
        [$form->id, '2026-12-22', SubmissionOutcome::Received, 2, '2026-12-22 23:59:00'],
        [$form->id, '2026-12-23', SubmissionOutcome::Received, 1, '2026-12-23 00:01:00'],
    ]);
});

it('takes nothing from a form that is not open, and says how it stands', function (Form $form, FormState $state): void {
    expect(fn () => sendForm($form, ['naam' => 'R. Bakker']))
        ->toThrow(fn (FormNotTakingSubmissions $refused) => expect($refused->state)->toBe($state));

    expect(FormSubmission::query()->count())->toBe(0);
    Event::assertNotDispatched(FormSubmitted::class);
})->with([
    'a draft' => [fn (): Form => Form::factory()->create(), FormState::Draft],
    'a closed form' => [fn (): Form => Form::factory()->closed()->create(), FormState::Closed],
]);

it('takes nothing from a form that went meanwhile', function (): void {
    $form = receivingForm();
    Form::query()->whereKey($form->id)->delete();

    expect(fn () => sendForm($form, ['naam' => 'R. Bakker']))
        ->toThrow(fn (FormNotTakingSubmissions $refused) => expect($refused->state)->toBeNull());
});

it('reads whether the form is open again, not from the form it is handed', function (): void {
    $form = receivingForm();
    Form::query()->whereKey($form->id)->update(['state' => 'closed']);

    expect(fn () => sendForm($form, ['naam' => 'R. Bakker']))->toThrow(FormNotTakingSubmissions::class);
});

it('takes nothing when a field refuses its answer, and says which', function (): void {
    $form = receivingForm();

    try {
        sendForm($form, ['naam' => '', 'e-mailadres' => 'geen adres']);
        $this->fail('The answers were taken.');
    } catch (AnswersRefused $refused) {
        expect($refused->refusals)->toEqual([
            'naam' => new AnswerRefusal(AnswerError::Empty),
            'e-mailadres' => new AnswerRefusal(AnswerError::EmailInvalid),
        ]);
    }

    expect(FormSubmission::query()->count())->toBe(0);
    Event::assertNotDispatched(FormSubmitted::class);
});

it('keeps only the path of the page the form was sent from', function (?string $page, ?string $kept): void {
    expect(sendForm(receivingForm(), ['naam' => 'R. Bakker'], $page)->sent_from)->toBe($kept);
})->with([
    'a path' => ['/over-ons/contact', '/over-ons/contact'],
    'without what follows the path' => ['/contact?e-mailadres=r.bakker@example.com#formulier', '/contact'],
    'no page' => [null, null],
    'an address elsewhere' => ['https://example.com/contact', null],
    'an address without a scheme' => ['//example.com/contact', null],
    'no path' => ['contact', null],
    'a line break' => ["/contact\r\n/elders", null],
    'too long' => ['/'.str_repeat('a', 255), null],
]);

it('confirms only when the form confirms and the visitor gave an e-mail address', function (bool $confirms, array $sent, bool $confirmed): void {
    sendForm(receivingForm($confirms), $sent);

    Event::assertDispatched(FormSubmitted::class, fn (FormSubmitted $event): bool => $event->confirms === $confirmed);
})->with([
    'the form confirms' => [true, ['naam' => 'R. Bakker', 'e-mailadres' => 'r.bakker@example.com'], true],
    'the form does not confirm' => [false, ['naam' => 'R. Bakker', 'e-mailadres' => 'r.bakker@example.com'], false],
    'no e-mail address' => [true, ['naam' => 'R. Bakker'], false],
]);

it('confirms to one address only a few times an hour, and still takes what is sent', function (): void {
    $form = receivingForm();

    foreach (range(1, ReceiveSubmission::CONFIRMATIONS_PER_ADDRESS) as $round) {
        sendForm($form, ['naam' => 'R. Bakker', 'e-mailadres' => 'r.bakker@example.com'], network: "192.0.2.{$round}");
    }

    sendForm($form, ['naam' => 'R. Bakker', 'e-mailadres' => 'R.Bakker@Example.com'], network: '198.51.100.1');

    expect(FormSubmission::query()->count())->toBe(ReceiveSubmission::CONFIRMATIONS_PER_ADDRESS + 1);

    $this->travel(61)->minutes();
    sendForm($form, ['naam' => 'R. Bakker', 'e-mailadres' => 'r.bakker@example.com'], network: '198.51.100.1');

    expect(confirmationsSoFar())->toBe([...array_fill(0, ReceiveSubmission::CONFIRMATIONS_PER_ADDRESS, true), false, true]);
});

it('confirms from one network only so many times an hour', function (): void {
    $form = receivingForm();

    foreach (range(1, ReceiveSubmission::CONFIRMATIONS_PER_NETWORK) as $round) {
        sendForm($form, ['naam' => 'R. Bakker', 'e-mailadres' => "bezoeker{$round}@example.com"]);
    }

    sendForm($form, ['naam' => 'R. Bakker', 'e-mailadres' => 'nog-een@example.com']);
    sendForm($form, ['naam' => 'R. Bakker', 'e-mailadres' => 'van-elders@example.com'], network: '198.51.100.1');

    expect(array_slice(confirmationsSoFar(), -2))->toBe([false, true]);
});
