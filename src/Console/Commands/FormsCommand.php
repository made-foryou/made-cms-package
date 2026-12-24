<?php

declare(strict_types=1);

namespace Made\CmsPackage\Console\Commands;

use Illuminate\Console\Command;
use Made\CmsPackage\Content\Actions\FindLinks;
use Made\CmsPackage\Content\Enums\LinkStanding;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Forms\Actions\FindDefaultFormAddress;
use Made\CmsPackage\Forms\Actions\FindFormRecipient;
use Made\CmsPackage\Forms\Actions\ListFormOpenRefusals;
use Made\CmsPackage\Forms\Actions\ListHeldSubmissions;
use Made\CmsPackage\Forms\Actions\MailFormTests;
use Made\CmsPackage\Forms\Data\HeldSubmissions;
use Made\CmsPackage\Forms\Data\TestMail;
use Made\CmsPackage\Forms\Enums\AfterSending;
use Made\CmsPackage\Forms\Enums\FormState;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormSetupKey;
use Made\CmsPackage\Http\Cms\Day;
use Made\CmsPackage\Support\MailAddress;
use Made\CmsPackage\Support\SiteMail;
use Symfony\Component\Console\Formatter\OutputFormatter;

/**
 * Checks whether the forms of the site can take submissions and mail them: one line per form with what it misses,
 * the forms an editor removed and the mail of the site. Fails when an open form cannot take anything, so a deploy
 * stops; it never asks anything, and mails only with --test-mail: one test to every address an open form mails to.
 */
final class FormsCommand extends Command
{
    protected $signature = 'made-cms:forms
        {--test-mail : Send one test mail to every address an open form mails to}';

    protected $description = 'Check whether every form of the Made CMS can take submissions and mail them';

    public function handle(): int
    {
        $forms = Form::query()->alphabetical()->get();
        $removed = FormSetupKey::query()->removed()->keys();

        if ($forms->isEmpty() && $removed === []) {
            $this->components->info(self::text('none'));

            return self::SUCCESS;
        }

        $held = [];

        foreach (ListHeldSubmissions::run() as $waiting) {
            $held[$waiting->formId] = $waiting;
        }

        $openCannotTake = false;

        foreach ($forms as $form) {
            $openCannotTake = ! $this->checkForm($form, $held[$form->id] ?? null) || $openCannotTake;
        }

        // The warning stands apart by itself, with an empty line above and below it.
        if ($removed !== []) {
            $this->components->warn(self::text('removed', ['keys' => implode(', ', $removed)]));
        } else {
            $this->newLine();
        }

        $mailLeaves = $this->checkMail();
        $anyOpen = $forms->contains(fn (Form $form): bool => $form->state === FormState::Open);
        $canTake = ! $openCannotTake && (! $anyOpen || $mailLeaves);
        $testMailsLeft = ! $this->option('test-mail') || $this->sendTestMails();

        if (! $canTake) {
            $this->components->error(self::text('failed'));
        }

        if (! $testMailsLeft) {
            $this->components->error(self::text('test_mail.failed'));
        }

        if (! $canTake || ! $testMailsLeft) {
            return self::FAILURE;
        }

        $this->components->info(self::text($anyOpen ? 'passed' : 'none_open'));

        return self::SUCCESS;
    }

    /**
     * Writes the line of a form and what it misses.
     *
     * @return bool false when the form is open and cannot take a submission
     */
    private function checkForm(Form $form, ?HeldSubmissions $held): bool
    {
        $recipient = FindFormRecipient::run($form);
        $state = self::text("states.{$form->state->value}");

        $this->components->twoColumnDetail(
            OutputFormatter::escape(self::text('form', ['key' => $form->key, 'name' => $form->name])),
            OutputFormatter::escape($recipient === null
                ? self::text('no_recipient', ['state' => $state])
                : self::text('recipient', ['state' => $state, 'address' => $recipient])),
        );

        $isOpen = $form->state === FormState::Open;
        $refusals = ListFormOpenRefusals::run($form);

        foreach ($refusals as $refusal) {
            if ($isOpen) {
                $this->failing(self::text("refusals.{$refusal->value}"));
            } else {
                $this->warning(self::text("refusals.{$refusal->value}"));
            }
        }

        if (! $isOpen) {
            $this->warning(self::text($form->state === FormState::Draft ? 'draft' : 'closed'));
        }

        $thanksPageProblem = $this->thanksPageProblem($form);

        if ($thanksPageProblem !== null) {
            $this->warning(self::text($thanksPageProblem));
        }

        if ($held !== null) {
            $this->warning(trans_choice('made-cms-package::console.forms.held', $held->count, ['since' => Day::moment($held->oldest, app()->getLocale())])
                .($held->lastFailure === null ? '' : ' '.self::text("held_reasons.{$held->lastFailure->value}"))
                .($held->schedulerStopped ? ' '.self::text('held_reasons.late') : ''));
        }

        return ! $isOpen || $refusals === [];
    }

    /**
     * What keeps a visitor from the thank-you page of a form, as the key of its text; null when nothing does. A page
     * they cannot open, gone or not published yet, sends nobody there: they read the thank-you text at the form. An
     * address that does not work does send them there.
     */
    private function thanksPageProblem(Form $form): ?string
    {
        if ($form->after_sending !== AfterSending::Page || $form->thanks_link_id === null) {
            return null;
        }

        $link = Link::query()->whereKey($form->thanks_link_id)->first();
        $standing = $link === null ? LinkStanding::Gone : LinkStanding::ofLink($link);

        return match (true) {
            $standing === LinkStanding::Draft => 'thanks_page_draft',
            $standing->isBroken() => FindLinks::run([['link' => $form->thanks_link_id]])->href($form->thanks_link_id) === null ? 'thanks_page_gone' : 'thanks_page_broken',
            default => null,
        };
    }

    /**
     * Writes how the site mails and what keeps its mail in.
     *
     * @return bool whether a mail of the site leaves it
     */
    private function checkMail(): bool
    {
        $from = SiteMail::fromAddress();

        $this->components->twoColumnDetail(
            self::text('mail'),
            OutputFormatter::escape($from === null
                ? self::text('mail_no_from', ['transport' => $this->mailerName()])
                : self::text('mail_setup', ['transport' => $this->mailerName(), 'address' => $from])),
        );

        $problems = $this->mailerProblems();

        if ($from === null) {
            $problems[] = self::text('no_from');
        }

        foreach ($problems as $problem) {
            $this->failing($problem);
        }

        $default = FindDefaultFormAddress::run();

        // Only a warning: an open form that counts on this address already fails on its own line.
        if ($default !== null && ! MailAddress::isValid($default)) {
            $this->warning(self::text('default_address_invalid', ['address' => $default]));
        }

        return $problems === [];
    }

    /**
     * The transport the site mails with, and the mailers in it when it is a failover or a round robin.
     */
    private function mailerName(): string
    {
        $mailer = SiteMail::mailer();
        $name = SiteMail::transport() ?? $mailer ?? self::text('no_mailer');
        $mailers = array_diff(array_keys(SiteMail::mailers()), [$mailer]);

        return $mailers === [] ? $name : $name.' ('.implode(', ', $mailers).')';
    }

    /**
     * What keeps a mail in at the mailer of the site, or at one of the mailers in it.
     *
     * @return list<string>
     */
    private function mailerProblems(): array
    {
        $mailer = SiteMail::mailer() ?? '';
        $transport = SiteMail::transport();
        $mailers = SiteMail::mailers();

        if ($transport === null || $mailers === []) {
            return [self::text('mailer_missing', ['mailer' => $mailer])];
        }

        if (SiteMail::keeps($transport)) {
            return [self::text('mail_kept', ['transport' => $transport])];
        }

        $problems = [];

        foreach ($mailers as $inside => $insideTransport) {
            if ($insideTransport === null) {
                $problems[] = self::text('mailer_missing_inside', ['mailer' => $mailer, 'inside' => $inside]);
            } elseif (SiteMail::keeps($insideTransport)) {
                $problems[] = self::text('mail_kept_inside', ['mailer' => $mailer, 'inside' => $inside, 'transport' => $insideTransport]);
            }
        }

        return $problems;
    }

    /**
     * Sends the test mails and writes how each went.
     *
     * @return bool whether every test mail left the site
     */
    private function sendTestMails(): bool
    {
        $mails = MailFormTests::run();
        $this->newLine();

        if ($mails === []) {
            $this->components->warn(self::text('test_mail.none'));

            return true;
        }

        $allLeft = true;

        foreach ($mails as $mail) {
            $allLeft = $this->reportTestMail($mail) && $allLeft;
        }

        return $allLeft;
    }

    private function reportTestMail(TestMail $mail): bool
    {
        $keeping = array_keys(array_filter(SiteMail::mailers(), SiteMail::keeps(...)));
        $outcome = match (true) {
            ! $mail->tried => '<fg=yellow>'.self::text('test_mail.not_tried').'</>',
            $mail->failure !== null => '<fg=red>'.self::text('test_mail.not_sent').'</>',
            SiteMail::keeps(SiteMail::transport()) => '<fg=red>'.OutputFormatter::escape(self::text('test_mail.kept', ['transport' => SiteMail::transport() ?? ''])).'</>',
            // A failover does not tell which of its mailers took the mail.
            $keeping !== [] => '<fg=yellow>'.OutputFormatter::escape(self::text('test_mail.maybe_kept', ['mailers' => implode(', ', $keeping)])).'</>',
            default => '<fg=green>'.self::text('test_mail.sent').'</>',
        };

        $this->components->twoColumnDetail(OutputFormatter::escape(self::text('test_mail.address', ['address' => $mail->address])), $outcome);
        $this->line('  '.OutputFormatter::escape(self::text('test_mail.forms', ['forms' => implode(', ', $mail->forms)])));

        if ($mail->failure !== null) {
            $this->failing(self::text('test_mail.reason', [
                'reason' => self::text("held_reasons.{$mail->failure->value}"),
                'exception' => $mail->exception ?? '',
                'code' => (string) $mail->code,
            ]));
        }

        return $mail->tried && $mail->failure === null && ! SiteMail::keeps(SiteMail::transport());
    }

    private function failing(string $text): void
    {
        $this->line('  <fg=red>✗ '.OutputFormatter::escape($text).'</>');
    }

    private function warning(string $text): void
    {
        $this->line('  <fg=yellow>! '.OutputFormatter::escape($text).'</>');
    }

    /**
     * @param  array<string, string>  $replace
     */
    private static function text(string $key, array $replace = []): string
    {
        return (string) __("made-cms-package::console.forms.{$key}", $replace);
    }
}
