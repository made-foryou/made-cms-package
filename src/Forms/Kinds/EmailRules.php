<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Kinds;

use Carbon\CarbonImmutable;
use Made\CmsPackage\Forms\Data\AnswerRefusal;
use Made\CmsPackage\Forms\Enums\AnswerError;

final class EmailRules extends KindRules
{
    public function tidy(array $settings, string $path): array
    {
        $this->refuseUnknown($settings, ['confirm'], $path);

        return [
            'confirm' => $this->tidyBool($settings, 'confirm', false, $path),
        ];
    }

    /**
     * The longest address mail is delivered to.
     */
    public const int MAX_LENGTH = 254;

    /**
     * With the address asked twice, the visitor sends ['address' => …, 'again' => …].
     */
    protected function answer(mixed $sent, array $settings, CarbonImmutable $today): ?string
    {
        $confirm = $this->boolSetting($settings, 'confirm', false);
        $address = $this->sentLine($confirm && is_array($sent) ? ($sent['address'] ?? null) : $sent);

        if ($address === null) {
            return null;
        }

        if (mb_strlen($address) > self::MAX_LENGTH || filter_var($address, FILTER_VALIDATE_EMAIL) === false) {
            $this->refuseAnswer(AnswerError::EmailInvalid);
        }

        $again = is_array($sent) ? $this->sentLine($sent['again'] ?? null) : null;

        if ($confirm && mb_strtolower($address) !== mb_strtolower($again ?? '')) {
            $this->refuseAnswer(AnswerError::EmailsDiffer);
        }

        return $address;
    }

    protected function checks(array $settings): array
    {
        return $this->boolSetting($settings, 'confirm', false)
            ? [new AnswerRefusal(AnswerError::EmailInvalid), new AnswerRefusal(AnswerError::EmailsDiffer)]
            : [new AnswerRefusal(AnswerError::EmailInvalid)];
    }

    protected function attributes(array $settings, CarbonImmutable $today): array
    {
        return ['type' => 'email', 'maxlength' => self::MAX_LENGTH, 'autocomplete' => 'email'];
    }
}
