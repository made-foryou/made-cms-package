<?php

declare(strict_types=1);

namespace Made\CmsPackage\Console\Commands;

use Illuminate\Console\Command;
use Made\CmsPackage\Forms\Actions\MailDueSubmissions;

/**
 * Mails the submissions of forms whose mail failed before, once their next attempt has come; the package runs it every
 * five minutes. A mail that fails is in the log of the site, with the reason.
 */
final class MailFormSubmissionsCommand extends Command
{
    protected $signature = 'made-cms:forms:mail';

    protected $description = 'Mail the submissions of Made CMS forms whose mail failed before';

    public function handle(): int
    {
        $round = MailDueSubmissions::run();

        $this->components->info(trans_choice('made-cms-package::console.forms_mail.mailed', $round->mailed));

        if ($round->failed > 0) {
            $this->components->warn(trans_choice('made-cms-package::console.forms_mail.failed', $round->failed));
        }

        if ($round->stopped) {
            $this->components->warn(__('made-cms-package::console.forms_mail.stopped'));
        }

        return self::SUCCESS;
    }
}
