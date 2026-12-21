<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Kinds;

use Carbon\CarbonImmutable;
use Made\CmsPackage\Forms\Data\AnswerRefusal;
use Made\CmsPackage\Forms\Enums\AnswerError;

final class PhoneRules extends KindRules
{
    public function tidy(array $settings, string $path): array
    {
        $this->refuseUnknown($settings, ['dutch_only'], $path);

        return [
            'dutch_only' => $this->tidyBool($settings, 'dutch_only', false, $path),
        ];
    }

    /**
     * A number keeps the way the visitor wrote it: digits, spaces, a plus at the start, dashes or brackets, and from
     * 6 to 15 digits, the most a phone number has anywhere.
     */
    protected function answer(mixed $sent, array $settings, CarbonImmutable $today): ?string
    {
        $number = $this->sentLine($sent);

        if ($number === null) {
            return null;
        }

        $digits = strlen((string) preg_replace('/\D/', '', $number));

        if (preg_match('/^\+?[\d ()-]+$/', $number) !== 1 || $digits < 6 || $digits > 15) {
            $this->refuseAnswer(AnswerError::PhoneInvalid);
        }

        if ($this->boolSetting($settings, 'dutch_only', false) && ! $this->isDutch($number)) {
            $this->refuseAnswer(AnswerError::DutchPhoneInvalid);
        }

        return $number;
    }

    /**
     * Ten digits starting with 0, or +31 or 0031 with the nine after the 0, which some write as (0).
     */
    private function isDutch(string $number): bool
    {
        $compact = (string) preg_replace('/[\s()-]/', '', str_replace('(0)', '', $number));

        return preg_match('/^(?:0|\+31|0031)[1-9]\d{8}$/', $compact) === 1;
    }

    protected function checks(array $settings): array
    {
        return [new AnswerRefusal($this->boolSetting($settings, 'dutch_only', false) ? AnswerError::DutchPhoneInvalid : AnswerError::PhoneInvalid)];
    }

    protected function attributes(array $settings, CarbonImmutable $today): array
    {
        return ['type' => 'tel', 'autocomplete' => 'tel'];
    }
}
