<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Kinds;

use Carbon\CarbonImmutable;
use Made\CmsPackage\Forms\Data\FieldParts;
use Made\CmsPackage\Forms\Data\TypedAnswer;
use Made\CmsPackage\Forms\Enums\AnswerError;
use Made\CmsPackage\Forms\Enums\FormDefinitionError;
use Made\CmsPackage\Forms\Exceptions\InvalidAnswer;

/**
 * One box to tick, such as agreeing to the privacy statement; its label is the text beside the box.
 */
final class CheckboxRules extends KindRules
{
    public function tidy(array $settings, string $path): array
    {
        $this->refuseUnknown($settings, ['link'], $path);

        return ['link' => $this->tidyLink($settings, $path)];
    }

    /**
     * The id of the link destination behind the text, which opens in a new tab; none for a text without a link.
     *
     * @param  array<string, mixed>  $settings
     */
    private function tidyLink(array $settings, string $path): ?int
    {
        $value = $settings['link'] ?? null;

        if ($value === null) {
            return null;
        }

        $link = $this->wholeNumber($value);

        $this->refuseWhen($link === null || $link < 1, "{$path}.link", FormDefinitionError::SettingInvalid);

        return $link;
    }

    /**
     * A ticked box is yes; a box that is not ticked sends nothing, which stays nothing.
     */
    protected function answer(mixed $sent, array $settings, CarbonImmutable $today): ?bool
    {
        return $this->isTicked($sent) ? true : null;
    }

    public function parts(array $settings): FieldParts
    {
        return new FieldParts(linkId: $this->intSetting($settings, 'link'));
    }

    public function typed(mixed $sent): TypedAnswer
    {
        return new TypedAnswer(ticked: $this->isTicked($sent));
    }

    private function isTicked(mixed $sent): bool
    {
        return in_array($sent, [true, 1, '1', 'on', 'yes', 'true'], true);
    }

    /**
     * Yes or no: a box left empty is an answer too.
     */
    protected function answerText(mixed $answer, array $settings): ?string
    {
        return match ($answer) {
            true => (string) __('made-cms-package::forms.answer_texts.yes'),
            null => (string) __('made-cms-package::forms.answer_texts.no'),
            default => null,
        };
    }

    protected function missing(array $settings): InvalidAnswer
    {
        return InvalidAnswer::because(AnswerError::NotTicked);
    }
}
