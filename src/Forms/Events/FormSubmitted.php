<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A visitor sent a form and the CMS keeps it until its mail is out. A site listens for it by the key of the form; the
 * answers are by the key of their field. Handle it synchronously, so the answers never end up in a queue payload.
 */
final class FormSubmitted implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    /**
     * @param  array<string, mixed>  $answers  the checked answers, null for a field the visitor left empty
     * @param  string|null  $page  the path of the page the form was sent from
     * @param  bool  $confirms  whether the visitor gets a confirmation
     */
    public function __construct(
        public readonly int $formId,
        public readonly string $formKey,
        public readonly int $submissionId,
        public readonly array $answers,
        public readonly ?string $page,
        public readonly bool $confirms,
    ) {}
}
