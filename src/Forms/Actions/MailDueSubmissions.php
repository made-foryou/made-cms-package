<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Actions;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Forms\Data\MailRound;
use Made\CmsPackage\Forms\Models\FormSubmission;

/**
 * One round of made-cms:forms:mail: mails the submissions whose next attempt has come, the longest waiting first. It
 * notes that it ran, so a screen can tell a scheduler that stands still from a mail server out of reach.
 */
final class MailDueSubmissions
{
    use AsAction;

    /**
     * The most submissions one round mails, so a round ends well before the next one starts.
     */
    public const int ROUND_LIMIT = 100;

    private const string RAN_KEY = 'made-cms-package.forms.mail-round';

    public function handle(): MailRound
    {
        $now = CarbonImmutable::now();
        Cache::forever(self::RAN_KEY, $now->getTimestamp());

        return MailSubmissions::run(FormSubmission::query()->due($now)->longestWaitingFirst()->ids(self::ROUND_LIMIT));
    }

    /**
     * Whether a round started since a moment.
     */
    public static function ranSince(CarbonImmutable $moment): bool
    {
        $ranAt = Cache::get(self::RAN_KEY);

        return is_int($ranAt) && $ranAt >= $moment->getTimestamp();
    }
}
