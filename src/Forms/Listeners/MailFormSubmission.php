<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Listeners;

use Made\CmsPackage\Forms\Actions\ConfirmSubmission;
use Made\CmsPackage\Forms\Actions\MailSubmission;
use Made\CmsPackage\Forms\Data\Confirmation;
use Made\CmsPackage\Forms\Events\FormSubmitted;

use function Illuminate\Support\defer;

/**
 * Mails a submission once the answer is sent, so the visitor never waits for the mail server, and then the
 * confirmation. A mail that fails waits for made-cms:forms:mail; the confirmation is tried only this once.
 */
final class MailFormSubmission
{
    public function handle(FormSubmitted $event): void
    {
        $submissionId = $event->submissionId;
        $confirmation = $event->confirms ? new Confirmation($event->formId, $event->answers, $event->page) : null;

        defer(static function () use ($submissionId, $confirmation): void {
            MailSubmission::run($submissionId);

            if ($confirmation !== null) {
                ConfirmSubmission::run($confirmation);
            }
        }, always: true);
    }
}
