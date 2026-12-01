<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\CheckedLinks;
use Made\CmsPackage\Content\Enums\LinkCheckStatus;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Support\HttpProbe;
use Made\CmsPackage\Support\Site;

final class CheckLinks
{
    use AsAction;

    public const string DEFAULT_AT = '03:10';

    public const int DEFAULT_TIMEOUT = 10;

    public const int MAX_TIMEOUT = 60;

    public const int DEFAULT_CONCURRENCY = 5;

    public const int MAX_CONCURRENCY = 20;

    /**
     * The round of the check (`made-cms:links:check`, every night): every address the site uses (LinkBuilder::toCheck())
     * is asked once, a few at a time, also when more destinations or places have it, and noted at the moment the round
     * began (RecordLinkCheck). An anchor is not asked. It runs in the command itself, so a host needs no queue.
     */
    public function handle(): CheckedLinks
    {
        $at = now()->toImmutable();
        $urls = [];

        foreach (Link::query()->toCheck()->orderBy('id')->get() as $link) {
            $url = Site::absolute((string) $link->url);

            if ($url !== null) {
                $urls[$link->id] = ['link' => $link, 'url' => $url];
            }
        }

        $asked = array_values(array_unique(array_column($urls, 'url')));
        $answers = array_combine($asked, HttpProbe::probe($asked, self::timeout(), self::concurrency()));
        $counts = [LinkCheckStatus::Works->value => 0, LinkCheckStatus::Broken->value => 0, LinkCheckStatus::CannotCheck->value => 0];
        $failing = 0;

        foreach ($urls as ['link' => $link, 'url' => $url]) {
            $checked = RecordLinkCheck::run($link, $answers[$url], $at);

            if ($checked->check_status !== LinkCheckStatus::Broken && $checked->check_failures > 0) {
                $failing++;
            } elseif ($checked->check_status !== null) {
                $counts[$checked->check_status->value]++;
            }
        }

        return new CheckedLinks(
            addresses: count($urls),
            works: $counts[LinkCheckStatus::Works->value],
            broken: $counts[LinkCheckStatus::Broken->value],
            cannotCheck: $counts[LinkCheckStatus::CannotCheck->value],
            failing: $failing,
        );
    }

    /**
     * The time of the night the check runs (`links.check.at`, "H:i" in the timezone of the app), else DEFAULT_AT.
     */
    public static function at(): string
    {
        $at = config('made-cms-package.links.check.at');

        return is_string($at) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $at) === 1 ? $at : self::DEFAULT_AT;
    }

    /**
     * The seconds the check waits for an address (`links.check.timeout`), within 1 and MAX_TIMEOUT.
     */
    public static function timeout(): int
    {
        return self::setting('timeout', self::DEFAULT_TIMEOUT, self::MAX_TIMEOUT);
    }

    /**
     * How many addresses the check asks at a time (`links.check.concurrency`), within 1 and MAX_CONCURRENCY.
     */
    public static function concurrency(): int
    {
        return self::setting('concurrency', self::DEFAULT_CONCURRENCY, self::MAX_CONCURRENCY);
    }

    private static function setting(string $key, int $default, int $max): int
    {
        $value = filter_var(config('made-cms-package.links.check.'.$key), FILTER_VALIDATE_INT);

        return is_int($value) && $value > 0 ? min($value, $max) : $default;
    }
}
