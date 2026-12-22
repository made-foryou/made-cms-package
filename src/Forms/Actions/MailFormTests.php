<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Actions;

use Illuminate\Support\Facades\Notification;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Forms\Data\TestMail;
use Made\CmsPackage\Forms\Enums\MailFailure;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Notifications\TestMailNotification;
use Made\CmsPackage\Support\Locale;
use Made\CmsPackage\Support\Site;
use Throwable;

/**
 * Mails one test to every address an open form mails to, the way the mail of a submission goes, so a developer sees
 * whether a submission would arrive. It runs only when asked (made-cms:forms --test-mail) and keeps nothing.
 */
final class MailFormTests
{
    use AsAction;

    /**
     * @return list<TestMail> one per address, in the order of the keys of their forms
     */
    public function handle(): array
    {
        $mails = [];

        foreach ($this->formsPerAddress() as [$address, $forms]) {
            $mails[] = $this->send($address, $forms);
        }

        return $mails;
    }

    /**
     * The open forms grouped by the address they mail to; two spellings of one address get one mail.
     *
     * @return list<array{string, list<string>}>
     */
    private function formsPerAddress(): array
    {
        $addresses = [];

        foreach (Form::query()->open()->alphabetical()->get() as $form) {
            $address = FindFormRecipient::run($form);

            if ($address === null) {
                continue;
            }

            $addresses[mb_strtolower($address)] ??= [$address, []];
            $addresses[mb_strtolower($address)][1][] = $form->name;
        }

        return array_values($addresses);
    }

    /**
     * @param  list<string>  $forms
     */
    private function send(string $address, array $forms): TestMail
    {
        try {
            $notification = new TestMailNotification($forms, Site::name(), Site::host());
            $notification->locale(Locale::launcher());

            Notification::route('mail', $address)->notifyNow($notification);
        } catch (Throwable $exception) {
            return new TestMail($address, $forms, MailFailure::of($exception), $exception::class, $exception->getCode());
        }

        return new TestMail($address, $forms);
    }
}
