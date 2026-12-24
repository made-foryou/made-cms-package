<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Kinds;

use Carbon\CarbonImmutable;
use Made\CmsPackage\Forms\Data\AnswerRefusal;
use Made\CmsPackage\Forms\Data\FieldParts;
use Made\CmsPackage\Forms\Data\TypedAnswer;
use Made\CmsPackage\Forms\Enums\AnswerError;
use Made\CmsPackage\Support\MailAddress;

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
    public const int MAX_LENGTH = MailAddress::MAX_LENGTH;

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

        if (! MailAddress::isValid($address)) {
            $this->refuseAnswer(AnswerError::EmailInvalid);
        }

        $again = is_array($sent) ? $this->sentLine($sent['again'] ?? null) : null;

        if ($confirm && mb_strtolower($address) !== mb_strtolower($again ?? '')) {
            $this->refuseAnswer(AnswerError::EmailsDiffer);
        }

        return $address;
    }

    public function parts(array $settings): FieldParts
    {
        return new FieldParts(twice: $this->boolSetting($settings, 'confirm', false));
    }

    public function typed(mixed $sent): TypedAnswer
    {
        return is_array($sent)
            ? new TypedAnswer(text: $this->sentLine($sent['address'] ?? null), again: $this->sentLine($sent['again'] ?? null))
            : new TypedAnswer(text: $this->sentLine($sent));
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
