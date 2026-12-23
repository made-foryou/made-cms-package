<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Kinds;

use Carbon\CarbonImmutable;
use Made\CmsPackage\Forms\Data\FieldParts;
use Made\CmsPackage\Forms\Data\TypedAnswer;
use Made\CmsPackage\Forms\Enums\AnswerError;
use Made\CmsPackage\Forms\Exceptions\InvalidAnswer;

final class SelectRules extends KindRules
{
    public function tidy(array $settings, string $path): array
    {
        $this->refuseUnknown($settings, ['options', 'placeholder'], $path);

        return [
            'options' => $this->tidyOptions($settings, $path),
            'placeholder' => $this->tidyText($settings, 'placeholder', self::PLACEHOLDER_MAX_LENGTH, $path),
        ];
    }

    protected function answer(mixed $sent, array $settings, CarbonImmutable $today): ?string
    {
        if (is_array($sent)) {
            $this->refuseAnswer(AnswerError::NothingSelected);
        }

        $option = $this->sentLine($sent);

        if ($option !== null && ! in_array($option, $this->optionsSetting($settings), true)) {
            $this->refuseAnswer(AnswerError::NothingSelected);
        }

        return $option;
    }

    public function parts(array $settings): FieldParts
    {
        return new FieldParts(options: $this->optionsSetting($settings), placeholder: $this->stringSetting($settings, 'placeholder'));
    }

    public function typed(mixed $sent): TypedAnswer
    {
        $option = $this->sentLine($sent);

        return new TypedAnswer(chosen: $option === null ? [] : [$option]);
    }

    protected function missing(array $settings): InvalidAnswer
    {
        return InvalidAnswer::because(AnswerError::NothingSelected);
    }
}
