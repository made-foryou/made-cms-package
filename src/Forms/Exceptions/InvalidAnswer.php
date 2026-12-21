<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Exceptions;

use Made\CmsPackage\Forms\Data\AnswerRefusal;
use Made\CmsPackage\Forms\Enums\AnswerError;
use RuntimeException;

final class InvalidAnswer extends RuntimeException
{
    private function __construct(
        public readonly AnswerRefusal $refusal,
    ) {
        parent::__construct("The answer cannot be taken: [{$refusal->error->value}].");
    }

    /**
     * @param  array<string, int|float|string>  $parameters
     */
    public static function because(AnswerError $error, array $parameters = []): self
    {
        return new self(new AnswerRefusal($error, $parameters));
    }
}
