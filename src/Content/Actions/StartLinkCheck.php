<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Lorisleiva\Actions\Concerns\AsAction;

use function Illuminate\Support\defer;

final class StartLinkCheck
{
    use AsAction;

    /** How long a round keeps others away at most, so one that was cut off does not stop the next for long. */
    public const int MINUTES = 15;

    private const string KEY = 'made-cms-package.links.check';

    /**
     * Starts a round of the check (CheckLinks) as an editor asks it: after the answer is sent, so the screen is back at
     * once. There is never more than one round, also not next to the nightly one (made-cms:links:check): two at the
     * same time would count one failure of an address twice and call it broken. False when one runs already.
     */
    public function handle(): bool
    {
        if (! self::claim()) {
            return false;
        }

        defer(static function (): void {
            try {
                CheckLinks::run();
            } finally {
                self::release();
            }
        }, self::KEY, always: true);

        return true;
    }

    /**
     * Takes the round, or says that another one has it. A cache that keeps nothing cannot tell, so it lets every round
     * through.
     */
    public static function claim(): bool
    {
        return Cache::add(self::KEY, now()->getTimestamp(), now()->addMinutes(self::MINUTES)) || self::since() === null;
    }

    public static function release(): void
    {
        Cache::forget(self::KEY);
    }

    /**
     * When the round that runs now began; null when none runs.
     */
    public static function since(): ?CarbonImmutable
    {
        $at = Cache::get(self::KEY);

        return is_numeric($at) ? CarbonImmutable::createFromTimestamp((int) $at, config()->string('app.timezone')) : null;
    }
}
