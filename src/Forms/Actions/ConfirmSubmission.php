<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Actions;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Forms\Data\Confirmation;
use Made\CmsPackage\Forms\Data\ConfirmationMail;
use Made\CmsPackage\Forms\Enums\MailFailure;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Notifications\ConfirmationNotification;
use Made\CmsPackage\Support\Site;
use Throwable;

/**
 * Sends a visitor the confirmation of what they sent, once: unlike the mail of the submission it is never tried
 * again, as the submission itself does not depend on it. Whether it goes out at all ReceiveSubmission decided.
 */
final class ConfirmSubmission
{
    use AsAction;

    /**
     * @return bool whether the confirmation went out
     */
    public function handle(Confirmation $confirmation): bool
    {
        $form = Form::query()->find($confirmation->formId);
        $email = $form === null ? null : DescribeSender::run($form, $confirmation->answers)->email;

        if ($form === null || $email === null) {
            return false;
        }

        $notification = new ConfirmationNotification(
            mail: new ConfirmationMail(
                formName: $form->name,
                purpose: $form->purpose,
                sentAt: CarbonImmutable::now(),
                replyTo: FindFormRecipient::run($form),
            ),
            site: Site::name(),
            host: Site::host(),
            siteUrl: Site::url('/'),
        );

        try {
            Notification::route('mail', $email)->notifyNow($notification);
        } catch (Throwable $exception) {
            // The id, the reason and the class and code of the failure only: never its message, which may hold the
            // address.
            Log::warning('Made CMS could not send a visitor the confirmation of a submission.', [
                'form' => $form->id,
                'reason' => MailFailure::of($exception)->value,
                'exception' => $exception::class,
                'code' => $exception->getCode(),
            ]);

            return false;
        }

        return true;
    }
}
