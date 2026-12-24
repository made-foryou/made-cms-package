<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Site;

use Made\CmsPackage\Forms\Actions\ReadBackAnswers;
use Made\CmsPackage\Forms\Data\TypedLine;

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

    /**
     * For a form that closed while the visitor filled it in: that nothing was sent, with what they filled in as text.
     *
     * @param  array<array-key, mixed>  $sent  what the visitor filled in, by the key of the field
     */
    public static function justClosed(string $key, array $sent): self
    {
        $answers = array_map(static fn (TypedLine $line): array => ['label' => $line->label, 'answer' => $line->text], ReadBackAnswers::run($key, $sent));

        return new self(
            FormReplyKind::Closed,
            (string) __('made-cms-package::forms.visitor.'.($answers === [] ? 'just_closed_empty' : 'just_closed')),
            answers: $answers,
        );
    }
}
