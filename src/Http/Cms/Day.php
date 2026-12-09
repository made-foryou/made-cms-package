<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Carbon\CarbonImmutable;

/**
 * A day as a screen of the CMS says it: short in a list ("vandaag", "gisteren", "morgen", "20 okt" in this year,
 * "12 mrt 2024" in another), in full in a sentence ("20 oktober", "12 maart 2024"), a moment as that day with its time
 * ("20 oktober, 14:12"), short ("14 nov 09:00"), a moment in a sentence ("op 14 november om 09:00", "morgen om
 * 09:00"), and a day that passed as how long ago ("vandaag", "gisteren", "3 dagen geleden"). Every moment is said in
 * the timezone of the app (app.timezone), the one an editor plans a moment in.
 */
final class Day
{
    public static function of(CarbonImmutable $moment, string $locale): string
    {
        $moment = self::local($moment);

        // The short month of some languages ends with a dot ("okt."), which reads as the end of a sentence in a list.
        return self::relative($moment, $locale)
            ?? str_replace('.', '', $moment->settings(['locale' => $locale])->isoFormat($moment->isCurrentYear() ? 'D MMM' : 'D MMM YYYY'));
    }

    public static function long(CarbonImmutable $moment, string $locale): string
    {
        $moment = self::local($moment);

        return self::relative($moment, $locale) ?? self::date($moment, $locale);
    }

    public static function moment(CarbonImmutable $moment, string $locale): string
    {
        return self::long($moment, $locale).', '.self::time(self::local($moment), $locale);
    }

    public static function shortMoment(CarbonImmutable $moment, string $locale): string
    {
        return self::of($moment, $locale).' '.self::time(self::local($moment), $locale);
    }

    public static function at(CarbonImmutable $moment, string $locale): string
    {
        $moment = self::local($moment);
        $relative = self::relative($moment, $locale);

        return $relative === null
            ? (string) __('made-cms-package::cms.dates.at', ['day' => self::date($moment, $locale), 'time' => self::time($moment, $locale)], $locale)
            : (string) __('made-cms-package::cms.dates.at_relative', ['day' => $relative, 'time' => self::time($moment, $locale)], $locale);
    }

    /**
     * How long ago a day was: today, yesterday, or the number of days, counted in whole days of the calendar.
     */
    public static function ago(CarbonImmutable $day, string $locale): string
    {
        $day = self::local($day)->startOfDay();
        $days = (int) $day->diffInDays(self::local(CarbonImmutable::now())->startOfDay());

        return match (true) {
            $days <= 0 => (string) __('made-cms-package::cms.dates.today', [], $locale),
            $days === 1 => (string) __('made-cms-package::cms.dates.yesterday', [], $locale),
            default => trans_choice('made-cms-package::cms.dates.days_ago', $days, ['count' => $days], $locale),
        };
    }

    /**
     * The moment as a field of the type datetime-local holds it, in the timezone of the app.
     */
    public static function input(CarbonImmutable $moment): string
    {
        return self::local($moment)->format('Y-m-d\\TH:i');
    }

    /**
     * The moment a field of the type datetime-local holds, read in the timezone of the app; the request checked its form.
     */
    public static function fromInput(string $value): CarbonImmutable
    {
        return CarbonImmutable::parse($value, config()->string('app.timezone'));
    }

    /**
     * The day of the moment as a field of the type date holds it, in the timezone of the app.
     */
    public static function dateInput(CarbonImmutable $moment): string
    {
        return self::local($moment)->format('Y-m-d');
    }

    /**
     * The day a field of the type date holds, at its start in the timezone of the app, so its date reads as typed.
     */
    public static function fromDateInput(string $value): CarbonImmutable
    {
        return CarbonImmutable::parse($value, config()->string('app.timezone'))->startOfDay();
    }

    /**
     * The moment in the timezone of the app, for a view that says it in a form of its own.
     */
    public static function local(CarbonImmutable $moment): CarbonImmutable
    {
        return $moment->setTimezone(config()->string('app.timezone'));
    }

    /**
     * The date of a day in full, never "vandaag" or "gisteren": for a sentence such as "bijgewerkt op 2 december".
     */
    public static function date(CarbonImmutable $moment, string $locale): string
    {
        $moment = self::local($moment);

        return $moment->settings(['locale' => $locale])->isoFormat($moment->isCurrentYear() ? 'D MMMM' : 'D MMMM YYYY');
    }

    private static function time(CarbonImmutable $moment, string $locale): string
    {
        return $moment->settings(['locale' => $locale])->isoFormat('LT');
    }

    private static function relative(CarbonImmutable $moment, string $locale): ?string
    {
        return match (true) {
            $moment->isToday() => (string) __('made-cms-package::cms.dates.today', [], $locale),
            $moment->isYesterday() => (string) __('made-cms-package::cms.dates.yesterday', [], $locale),
            $moment->isTomorrow() => (string) __('made-cms-package::cms.dates.tomorrow', [], $locale),
            default => null,
        };
    }
}
