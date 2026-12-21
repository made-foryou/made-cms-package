<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Data;

/**
 * The confirmation a visitor gets of what they sent: to the address they gave in the answers.
 */
final readonly class Confirmation
{
    /**
     * @param  array<string, mixed>  $answers  the checked answers, by the key of their field
     * @param  string|null  $page  the path of the page the form was sent from
     */
    public function __construct(
        public int $formId,
        public array $answers,
        public ?string $page,
    ) {}
}
