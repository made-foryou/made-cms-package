<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Data;

use Made\CmsPackage\Forms\Enums\AnswerError;

/**
 * Why a field refuses the answer of a visitor, with what the sentence about it needs, such as the most characters.
 */
final readonly class AnswerRefusal
{
    /**
     * @param  array<string, int|float|string>  $parameters
     */
    public function __construct(
        public AnswerError $error,
        public array $parameters = [],
    ) {}
}
