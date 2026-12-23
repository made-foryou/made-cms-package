<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Forms\Data\Submission;
use Made\CmsPackage\Forms\Enums\FormState;
use Made\CmsPackage\Forms\Enums\SubmissionOutcome;
use Made\CmsPackage\Forms\Events\FormSubmitted;
use Made\CmsPackage\Forms\Exceptions\AnswersRefused;
use Made\CmsPackage\Forms\Exceptions\FormNotTakingSubmissions;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormSubmission;

/**
 * The one way in for what a visitor sends: checks it, keeps it until its mail is out and decides whether the visitor
 * gets a confirmation.
 */
final class ReceiveSubmission
{
    use AsAction;

    /**
     * How many confirmations one address gets in an hour: the form mails a text of the site to an address a visitor
     * typed, so nobody can flood someone else's inbox through it.
     */
    public const int CONFIRMATIONS_PER_ADDRESS = 3;

    /**
     * How many confirmations go out in an hour for what is sent from one network.
     */
    public const int CONFIRMATIONS_PER_NETWORK = 20;

    /**
     * How often it tries when the database breaks off one of two submissions that wait for each other, such as the
     * first two of a day.
     */
    private const int ATTEMPTS = 3;

    /**
     * The longest path of a page it keeps, as long as the column.
     */
    public const int PAGE_MAX_LENGTH = 255;

    /**
     * @throws FormNotTakingSubmissions when the form is not open
     * @throws AnswersRefused when a field refuses its answer
     */
    public function handle(Submission $submission): FormSubmission
    {
        [$form, $received] = DB::transaction(function () use ($submission): array {
            // A shared lock: a form that closes meanwhile closes after this submission, never halfway through it.
            $form = Form::query()->whereKey($submission->form->id)->sharedLock()->first();

            if ($form?->state !== FormState::Open) {
                throw FormNotTakingSubmissions::for($submission->form->id, $form?->state);
            }

            $checked = CheckAnswers::run($form, $submission->sent);

            if ($checked->refusals !== []) {
                throw AnswersRefused::for($form->id, $checked->refusals);
            }

            $received = FormSubmission::query()->create([
                'form_id' => $form->id,
                'answers' => $checked->answers,
                'sent_from' => $this->path($submission->page),
                'next_attempt_at' => now(),
            ]);

            // Last, so the row every submission of the day adds to is held as short as can be.
            TallySubmission::run($form->id, SubmissionOutcome::Received);

            return [$form, $received];
        }, self::ATTEMPTS);

        FormSubmitted::dispatch(
            $form->id,
            $form->key,
            $received->id,
            $received->answers,
            $this->confirms($form, $received->answers, $submission->network),
        );

        return $received;
    }

    /**
     * Only the path of a page of the site, without what follows it: that may hold what the visitor typed.
     */
    private function path(?string $page): ?string
    {
        if ($page === null || ! str_starts_with($page, '/') || str_starts_with($page, '//')) {
            return null;
        }

        $path = explode('?', explode('#', $page, 2)[0], 2)[0];

        return mb_strlen($path) <= self::PAGE_MAX_LENGTH && preg_match('/[\p{C}\s]/u', $path) === 0 ? $path : null;
    }

    /**
     * A confirmation goes out when the form confirms, the visitor gave an address and the limits allow it. Above a
     * limit the submission still comes in, without a confirmation.
     *
     * @param  array<string, mixed>  $answers
     */
    private function confirms(Form $form, array $answers, ?string $network): bool
    {
        $email = $form->confirms ? DescribeSender::run($form, $answers)->email : null;

        if ($email === null) {
            return false;
        }

        $limits = ['made-cms-package.form-confirmation-address|'.hash('sha256', mb_strtolower($email)) => self::CONFIRMATIONS_PER_ADDRESS];

        if ($network !== null && $network !== '') {
            $limits['made-cms-package.form-confirmation-network|'.$network] = self::CONFIRMATIONS_PER_NETWORK;
        }

        $withinLimits = true;

        // Count first and then compare: two submissions at the same moment can then never both slip in under the limit.
        foreach ($limits as $key => $maximum) {
            if (RateLimiter::hit($key, 3600) > $maximum) {
                $withinLimits = false;
            }
        }

        return $withinLimits;
    }
}
