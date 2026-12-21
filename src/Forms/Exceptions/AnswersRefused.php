<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Exceptions;

use Made\CmsPackage\Forms\Data\AnswerRefusal;
use RuntimeException;

/**
 * One or more fields refuse what a visitor sent, so the form takes nothing.
 */
final class AnswersRefused extends RuntimeException
{
    /**
     * @param  array<string, AnswerRefusal>  $refusals  by the key of the field
     */
    private function __construct(
        public readonly int $formId,
        public readonly array $refusals,
    ) {
        parent::__construct("The form [{$formId}] refuses the answers to [".implode(', ', array_keys($refusals)).'].');
    }

    /**
     * @param  array<string, AnswerRefusal>  $refusals
     */
    public static function for(int $formId, array $refusals): self
    {
        return new self($formId, $refusals);
    }
}
