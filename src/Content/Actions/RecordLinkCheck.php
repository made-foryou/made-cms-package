<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Enums\LinkCheckStatus;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\LinkProblem;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Support\HttpAnswer;

final class RecordLinkCheck
{
    use AsAction;

    /**
     * The checks in a row that break an address that may be back the next night (decision 1 of #81).
     */
    public const int FAILURES_TO_BREAK = 2;

    /**
     * Notes what an address answered, the one place that says when it is broken (decisions 1, 2 and 5 of #81):
     *
     * - the page works and starts the count of failures again, as an answer that refuses the check does (that one is
     *   "cannot check": the site keeps out the checker, a visitor may get in);
     * - a failure that keeps a visitor from the page counts, and breaks an address after FAILURES_TO_BREAK in a row;
     *   below that it keeps what the address was (never checked stays never checked);
     * - on the site itself an answer that it is not there (404, 410, a redirect without end) breaks it at once, a
     *   server error counts as elsewhere, and no answer at all is "cannot check": a server that cannot reach its own
     *   address says nothing about the link.
     *
     * Every check keeps its reason, status, time and moment. It writes the columns of the check only, so the
     * destination is not changed for it (`updated_at` stays), with its row locked. A destination that is no address is
     * left as it is: it is judged when it is read (LinkStanding).
     */
    public function handle(Link $link, HttpAnswer $answer, ?CarbonImmutable $at = null): Link
    {
        if ($link->kind !== LinkKind::Address) {
            return $link;
        }

        DB::transaction(function () use ($link, $answer, $at): void {
            $stored = Link::query()->whereKey($link->id)->lockForUpdate()->first();

            if ($stored === null) {
                return;
            }

            $problem = LinkProblem::of($answer);
            [$status, $failures] = $this->judge($stored, $problem);

            Link::query()->whereKey($stored->id)->toBase()->update([
                'check_status' => $status?->value,
                'check_reason' => $problem?->value,
                'http_status' => $answer->status,
                'response_ms' => $answer->milliseconds,
                'check_failures' => $failures,
                'checked_at' => $at ?? now()->toImmutable(),
            ]);
        });

        return $link->refresh();
    }

    /**
     * @return array{LinkCheckStatus|null, int}
     */
    private function judge(Link $stored, ?LinkProblem $problem): array
    {
        if ($problem === null) {
            return [LinkCheckStatus::Works, 0];
        }

        $onSite = LinkTarget::from(['url' => (string) $stored->url])?->onSite() !== null;

        if (! $problem->breaks() || ($onSite && ! $problem->answered())) {
            return [LinkCheckStatus::CannotCheck, 0];
        }

        $failures = min($stored->check_failures + 1, 255);
        $needed = $onSite && $problem->isDefinite() ? 1 : self::FAILURES_TO_BREAK;

        return [$failures >= $needed ? LinkCheckStatus::Broken : $stored->check_status, $failures];
    }
}
