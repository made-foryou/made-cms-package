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
 * Any number of the options, at least and at most as many as the editor sets.
 */
final class ChoicesRules extends KindRules
{
    public function tidy(array $settings, string $path): array
    {
        $this->refuseUnknown($settings, ['options', 'min_choices', 'max_choices'], $path);

        $options = $this->tidyOptions($settings, $path);
        $min = $this->tidyLimit($settings, 'min_choices', count($options), $path);
        $max = $this->tidyLimit($settings, 'max_choices', count($options), $path);

        $this->refuseWhen($min !== null && $max !== null && $max < $min, "{$path}.max_choices", FormDefinitionError::RangeReversed);

        return ['options' => $options, 'min_choices' => $min, 'max_choices' => $max];
    }

    /**
     * The options the visitor ticked, each once, in the order of the field.
     *
     * @return non-empty-list<string>|null
     */
    protected function answer(mixed $sent, array $settings, CarbonImmutable $today): ?array
    {
        $options = $this->optionsSetting($settings);
        $chosen = [];

        foreach (is_array($sent) ? $sent : [$sent] as $choice) {
            if ($choice === null || (is_string($choice) && trim($choice) === '')) {
                continue;
            }

            $choice = is_string($choice) ? trim($choice) : null;

            if ($choice === null || ! in_array($choice, $options, true)) {
                $this->refuseAnswer(AnswerError::NothingChosen);
            }

            $chosen[$choice] = true;
        }

        $answer = array_values(array_filter($options, fn (string $option): bool => isset($chosen[$option])));

        if ($answer === []) {
            return null;
        }

        $min = $this->intSetting($settings, 'min_choices');
        $max = $this->intSetting($settings, 'max_choices');

        if ($min !== null && count($answer) < $min) {
            $this->refuseAnswer(AnswerError::TooFewChosen, ['min' => $min]);
        }

        if ($max !== null && count($answer) > $max) {
            $this->refuseAnswer(AnswerError::TooManyChosen, ['max' => $max]);
        }

        return $answer;
    }

    /**
     * The options ticked, in the order of the field.
     */
    protected function answerText(mixed $answer, array $settings): ?string
    {
        if (! is_array($answer) || $answer === [] || ! array_all($answer, fn (mixed $option): bool => is_string($option))) {
            return null;
        }

        return implode(', ', $answer);
    }

    public function parts(array $settings): FieldParts
    {
        return new FieldParts(options: $this->optionsSetting($settings));
    }

    public function typed(mixed $sent): TypedAnswer
    {
        $chosen = array_map($this->sentLine(...), array_values(is_array($sent) ? $sent : [$sent]));

        return new TypedAnswer(chosen: array_values(array_filter($chosen, is_string(...))));
    }

    protected function missing(array $settings): InvalidAnswer
    {
        $min = $this->intSetting($settings, 'min_choices');

        return $min !== null && $min > 1
            ? InvalidAnswer::because(AnswerError::TooFewChosen, ['min' => $min])
            : InvalidAnswer::because(AnswerError::NothingChosen);
    }

    protected function checks(array $settings): array
    {
        $min = $this->intSetting($settings, 'min_choices');
        $max = $this->intSetting($settings, 'max_choices');

        return array_values(array_filter([
            $min === null ? null : new AnswerRefusal(AnswerError::TooFewChosen, ['min' => $min]),
            $max === null ? null : new AnswerRefusal(AnswerError::TooManyChosen, ['max' => $max]),
        ]));
    }

    protected function requiredInBrowser(): bool
    {
        return false;
    }
}
