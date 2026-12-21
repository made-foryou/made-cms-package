<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Data;

/**
 * The answers of a visitor to the current fields of a form, by the key of the field: tidied where the field takes
 * the answer, and a refusal where it does not. Every current field is in one of the two.
 */
final readonly class CheckedAnswers
{
    /**
     * @param  array<string, mixed>  $answers  null for a field the visitor left empty
     * @param  array<string, AnswerRefusal>  $refusals
     */
    public function __construct(
        public array $answers,
        public array $refusals,
    ) {}
}
