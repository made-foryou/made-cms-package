<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Kinds;

use Carbon\CarbonImmutable;
use Made\CmsPackage\Forms\Data\AnswerRefusal;
use Made\CmsPackage\Forms\Data\FieldParts;
use Made\CmsPackage\Forms\Enums\AnswerError;
use Made\CmsPackage\Forms\Enums\TextRows;

final class LongTextRules extends KindRules
{
    /**
     * The most characters a long text holds, also when the editor sets no limit: about two pages.
     */
    public const int MAX_LENGTH = 5000;

    public function tidy(array $settings, string $path): array
    {
        $this->refuseUnknown($settings, ['rows', 'max_length', 'counter'], $path);

        return [
            'rows' => $this->tidyCase($settings, 'rows', TextRows::class, TextRows::Normal, $path),
            'max_length' => $this->tidyLimit($settings, 'max_length', self::MAX_LENGTH, $path),
            'counter' => $this->tidyBool($settings, 'counter', false, $path),
        ];
    }

    protected function answer(mixed $sent, array $settings, CarbonImmutable $today): ?string
    {
        $text = $this->sentText($sent);
        $max = $this->intSetting($settings, 'max_length') ?? self::MAX_LENGTH;

        if ($text !== null && mb_strlen($text) > $max) {
            $this->refuseAnswer(AnswerError::TooLong, ['max' => $max]);
        }

        return $text;
    }

    /**
     * It counts along only towards a limit the editor set.
     */
    public function parts(array $settings): FieldParts
    {
        return new FieldParts(counted: $this->boolSetting($settings, 'counter', false) ? $this->intSetting($settings, 'max_length') : null);
    }

    protected function checks(array $settings): array
    {
        $max = $this->intSetting($settings, 'max_length');

        return $max === null ? [] : [new AnswerRefusal(AnswerError::TooLong, ['max' => $max])];
    }

    protected function attributes(array $settings, CarbonImmutable $today): array
    {
        $rows = TextRows::tryFrom($this->stringSetting($settings, 'rows') ?? '') ?? TextRows::Normal;

        return ['rows' => $rows->lines(), 'maxlength' => $this->intSetting($settings, 'max_length') ?? self::MAX_LENGTH];
    }
}
