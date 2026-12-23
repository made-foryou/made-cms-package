<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Site;

/**
 * What a form shows once, right after a visitor sent it: how it was answered, the sentence that goes with it and what
 * the visitor filled in.
 */
final readonly class FormReply
{
    /**
     * @param  string|null  $notice  the sentence above the fields; null when the sentences stand under the fields
     * @param  array<array-key, mixed>  $sent  what the visitor filled in, by the key of the field
     * @param  array<array-key, array{error: string, text: string}>  $messages  by the key of the field that refuses its answer
     * @param  list<array{label: string, answer: string}>  $answers  what the visitor filled in as text, to copy from a form that closed
     */
    public function __construct(
        public FormReplyKind $kind,
        public ?string $notice = null,
        public array $sent = [],
        public array $messages = [],
        public array $answers = [],
    ) {}
}
