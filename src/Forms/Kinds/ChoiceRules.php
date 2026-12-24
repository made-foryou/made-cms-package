<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Kinds;

use Carbon\CarbonImmutable;
use Made\CmsPackage\Forms\Data\AnswerRefusal;
use Made\CmsPackage\Forms\Data\FieldParts;
use Made\CmsPackage\Forms\Data\TypedAnswer;
use Made\CmsPackage\Forms\Enums\AnswerError;
use Made\CmsPackage\Forms\Enums\FormDefinitionError;
use Made\CmsPackage\Forms\Exceptions\InvalidAnswer;

/**
 * One of the options, and when the editor allows it, something else the visitor writes down.
 */
final class ChoiceRules extends KindRules
{
    /**
     * The option a visitor sends for something else; no option of the editor may be named so.
     */
    public const string OTHER = '_other';

    public function tidy(array $settings, string $path): array
    {
        $this->refuseUnknown($settings, ['options', 'other'], $path);

        $options = $this->tidyOptions($settings, $path);
        $index = array_search(self::OTHER, $options, true);

        $this->refuseWhen($index !== false, "{$path}.options.{$index}", FormDefinitionError::SettingInvalid);

        return [
            'options' => $options,
            'other' => $this->tidyBool($settings, 'other', false, $path),
        ];
    }

    /**
     * With something else allowed, the visitor sends ['option' => …, 'other' => …]; something else is kept as
     * ['other' => …], so it never reads as one of the options.
     *
     * @return string|array{other: string}|null
     */
    protected function answer(mixed $sent, array $settings, CarbonImmutable $today): string|array|null
    {
        $option = $this->chosen($sent);

        if ($option === null) {
            return null;
        }

        if ($option === self::OTHER && $this->boolSetting($settings, 'other', false)) {
            return ['other' => $this->other(is_array($sent) ? ($sent['other'] ?? null) : null)];
        }

        if (! in_array($option, $this->optionsSetting($settings), true)) {
            $this->refuseAnswer(AnswerError::NothingChosen);
        }

        return $option;
    }

    public function parts(array $settings): FieldParts
    {
        return new FieldParts(options: $this->optionsSetting($settings), other: $this->boolSetting($settings, 'other', false));
    }

    public function typed(mixed $sent): TypedAnswer
    {
        $option = $this->chosen($sent);

        return new TypedAnswer(
            other: is_array($sent) ? $this->sentLine($sent['other'] ?? null) : null,
            chosen: $option === null ? [] : [$option],
        );
    }

    /**
     * The option, or what the visitor typed at something else, marked as such.
     */
    protected function answerText(mixed $answer, array $settings): ?string
    {
        if (is_array($answer)) {
            $other = $answer['other'] ?? null;

            return is_string($other) ? (string) __('made-cms-package::forms.answer_texts.other', ['answer' => $other]) : null;
        }

        return parent::answerText($answer, $settings);
    }

    protected function missing(array $settings): InvalidAnswer
    {
        return InvalidAnswer::because(AnswerError::NothingChosen);
    }

    /**
     * The option a visitor chose. Whoever only writes something else down, without choosing it, means it all the same:
     * nothing they typed is dropped in silence. An option they did choose counts over it.
     */
    private function chosen(mixed $sent): ?string
    {
        if (! is_array($sent)) {
            return $this->sentLine($sent);
        }

        return $this->sentLine($sent['option'] ?? null) ?? ($this->sentLine($sent['other'] ?? null) === null ? null : self::OTHER);
    }

    private function other(mixed $sent): string
    {
        $other = $this->sentLine($sent);

        if ($other === null) {
            $this->refuseAnswer(AnswerError::OtherMissing);
        }

        if (mb_strlen($other) > self::OPTION_MAX_LENGTH) {
            $this->refuseAnswer(AnswerError::TooLong, ['max' => self::OPTION_MAX_LENGTH]);
        }

        return $other;
    }

    protected function checks(array $settings): array
    {
        return $this->boolSetting($settings, 'other', false) ? [new AnswerRefusal(AnswerError::OtherMissing)] : [];
    }
}
