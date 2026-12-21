<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Kinds;

use Carbon\CarbonImmutable;
use Made\CmsPackage\Forms\Data\AnswerRefusal;
use Made\CmsPackage\Forms\Enums\AnswerError;
use Made\CmsPackage\Forms\Enums\EarliestDay;
use Made\CmsPackage\Forms\Enums\FormDefinitionError;
use Made\CmsPackage\Forms\Enums\LatestDay;

final class DateRules extends KindRules
{
    public function tidy(array $settings, string $path): array
    {
        $this->refuseUnknown($settings, ['earliest', 'latest'], $path);

        $earliest = $this->tidyCase($settings, 'earliest', EarliestDay::class, null, $path);
        $latest = $this->tidyCase($settings, 'latest', LatestDay::class, null, $path);

        $this->refuseWhen(
            $latest === LatestDay::Today->value && in_array($earliest, [EarliestDay::Tomorrow->value, EarliestDay::Week->value], true),
            "{$path}.latest",
            FormDefinitionError::RangeReversed,
        );

        return ['earliest' => $earliest, 'latest' => $latest];
    }

    /**
     * A day as a browser sends it (2027-03-10) or as people write it (10-03-2027, 10/3/2027), kept as 2027-03-10.
     */
    protected function answer(mixed $sent, array $settings, CarbonImmutable $today): ?string
    {
        $text = $this->sentLine($sent);

        if ($text === null) {
            return null;
        }

        $day = $this->day($text);
        $earliest = EarliestDay::tryFrom($this->stringSetting($settings, 'earliest') ?? '');
        $latest = LatestDay::tryFrom($this->stringSetting($settings, 'latest') ?? '');

        if ($earliest !== null && $day < $this->firstDay($earliest, $today)) {
            $this->refuseAnswer(AnswerError::TooEarly, ['earliest' => $earliest->value]);
        }

        if ($latest !== null && $day > $this->lastDay($latest, $today)) {
            $this->refuseAnswer(AnswerError::TooLate, ['latest' => $latest->value]);
        }

        return $day;
    }

    private function day(string $text): string
    {
        $matched = preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $text, $parts) === 1
            ? [(int) $parts[1], (int) $parts[2], (int) $parts[3]]
            : (preg_match('~^(\d{1,2})[-/](\d{1,2})[-/](\d{4})$~', $text, $parts) === 1 ? [(int) $parts[3], (int) $parts[2], (int) $parts[1]] : null);

        if ($matched === null || ! checkdate($matched[1], $matched[2], $matched[0])) {
            $this->refuseAnswer(AnswerError::DateInvalid);
        }

        return sprintf('%04d-%02d-%02d', ...$matched);
    }

    private function firstDay(EarliestDay $earliest, CarbonImmutable $today): string
    {
        $first = match ($earliest) {
            EarliestDay::Today => $today,
            EarliestDay::Tomorrow => $today->addDay(),
            EarliestDay::Week => $today->addWeek(),
        };

        return $first->toDateString();
    }

    private function lastDay(LatestDay $latest, CarbonImmutable $today): string
    {
        $last = match ($latest) {
            LatestDay::Today => $today,
            LatestDay::Month => $today->addMonthNoOverflow(),
            LatestDay::Year => $today->addYearNoOverflow(),
        };

        return $last->toDateString();
    }

    /**
     * The day written out in the language of the moment, such as 11 maart 2027.
     */
    protected function answerText(mixed $answer, array $settings): ?string
    {
        if (! is_string($answer) || preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $answer, $parts) !== 1 || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            return null;
        }

        return CarbonImmutable::createFromFormat('!Y-m-d', $answer)?->settings(['locale' => app()->getLocale()])->translatedFormat('j F Y');
    }

    protected function checks(array $settings): array
    {
        $earliest = EarliestDay::tryFrom($this->stringSetting($settings, 'earliest') ?? '');
        $latest = LatestDay::tryFrom($this->stringSetting($settings, 'latest') ?? '');

        return array_values(array_filter([
            $earliest === null ? null : new AnswerRefusal(AnswerError::TooEarly, ['earliest' => $earliest->value]),
            $latest === null ? null : new AnswerRefusal(AnswerError::TooLate, ['latest' => $latest->value]),
        ]));
    }

    protected function attributes(array $settings, CarbonImmutable $today): array
    {
        $earliest = EarliestDay::tryFrom($this->stringSetting($settings, 'earliest') ?? '');
        $latest = LatestDay::tryFrom($this->stringSetting($settings, 'latest') ?? '');

        return array_filter([
            'type' => 'date',
            'min' => $earliest === null ? null : $this->firstDay($earliest, $today),
            'max' => $latest === null ? null : $this->lastDay($latest, $today),
        ], fn (?string $value): bool => $value !== null);
    }
}
