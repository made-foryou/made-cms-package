<?php

declare(strict_types=1);

namespace Made\CmsPackage\Console\Commands;

use Illuminate\Console\Command;
use Made\CmsPackage\Content\Enums\LinkStanding;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Forms\Actions\FindFormRecipient;
use Made\CmsPackage\Forms\Actions\ListFormOpenRefusals;
use Made\CmsPackage\Forms\Actions\ListHeldSubmissions;
use Made\CmsPackage\Forms\Data\HeldSubmissions;
use Made\CmsPackage\Forms\Enums\AfterSending;
use Made\CmsPackage\Forms\Enums\FormState;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormSetupKey;
use Made\CmsPackage\Http\Cms\Day;
use Made\CmsPackage\Support\SiteMail;
use Symfony\Component\Console\Formatter\OutputFormatter;

/**
 * Checks whether the forms of the site can take submissions and mail them: one line per form with what it misses,
 * the forms an editor removed and the mail of the site. Fails when an open form cannot take anything, so a deploy
 * stops; it never asks anything and never mails by itself.
 */
final class FormsCommand extends Command
{
    protected $signature = 'made-cms:forms';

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

        if ($removed !== []) {
            $this->newLine();
            $this->components->warn(self::text('removed', ['keys' => implode(', ', $removed)]));
        }

        $mailLeaves = $this->checkMail();
        $anyOpen = $forms->contains(fn (Form $form): bool => $form->state === FormState::Open);

        if ($openCannotTake || ($anyOpen && ! $mailLeaves)) {
            $this->components->error(self::text('failed'));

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

        if ($this->thanksPageIsGone($form)) {
            $this->warning(self::text('thanks_page_gone'));
        }

        if ($held !== null) {
            $this->warning(trans_choice('made-cms-package::console.forms.held', $held->count, ['since' => Day::moment($held->oldest, app()->getLocale())])
                .' '.self::text('held_reasons.'.($held->lastFailure->value ?? 'late')));
        }

        return ! $isOpen || $refusals === [];
    }

    private function thanksPageIsGone(Form $form): bool
    {
        if ($form->after_sending !== AfterSending::Page || $form->thanks_link_id === null) {
            return false;
        }

        $link = Link::query()->whereKey($form->thanks_link_id)->first();

        return $link === null || LinkStanding::ofLink($link)->isBroken();
    }

    /**
     * Writes how the site mails and what keeps its mail in.
     *
     * @return bool whether a mail of the site leaves it
     */
    private function checkMail(): bool
    {
        $transport = SiteMail::transport();
        $from = SiteMail::fromAddress();
        $named = $transport ?? SiteMail::mailer() ?? self::text('no_mailer');

        $this->newLine();
        $this->components->twoColumnDetail(
            self::text('mail'),
            OutputFormatter::escape($from === null
                ? self::text('mail_no_from', ['transport' => $named])
                : self::text('mail_setup', ['transport' => $named, 'address' => $from])),
        );

        $problems = [];

        if ($transport === null) {
            $problems[] = self::text('mailer_missing', ['mailer' => SiteMail::mailer() ?? '']);
        } elseif (! SiteMail::delivers()) {
            $problems[] = self::text('mail_kept', ['transport' => $transport]);
        }

        if ($from === null) {
            $problems[] = self::text('no_from');
        }

        foreach ($problems as $problem) {
            $this->failing($problem);
        }

        return $problems === [];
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
