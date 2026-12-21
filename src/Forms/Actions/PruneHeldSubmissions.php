<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Actions;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Forms\Models\FormSubmission;

/**
 * Removes the submissions that could not be mailed in the days the CMS keeps them, from made-cms:prune: what a visitor
 * sent is never kept for ever only because a mail does not get out.
 */
final class PruneHeldSubmissions
{
    use AsAction;

    /**
     * The days the CMS keeps a submission that could not be mailed.
     */
    public const int KEEP_DAYS = 30;

    /**
     * @return int how many submissions went
     */
    public function handle(): int
    {
        $expired = FormSubmission::query()->unmailedSince(CarbonImmutable::now()->subDays(self::KEEP_DAYS));

        $perForm = (clone $expired)->countPerForm();

        if ($perForm === []) {
            return 0;
        }

        $pruned = $expired->delete();

        Log::warning('Made CMS removed submissions of forms that could not be mailed in '.self::KEEP_DAYS.' days.', ['forms' => $perForm]);

        return is_int($pruned) ? $pruned : 0;
    }
}
