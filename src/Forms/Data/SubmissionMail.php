<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Data;

use Carbon\CarbonImmutable;

/**
 * What the mail of a submission tells whoever gets it: which form, who sent it, from which page and when, and every
 * field with its answer.
 */
final readonly class SubmissionMail
{
    /**
     * @param  list<AnsweredField>  $fields  in the order of the form, also a field removed after the submission came in
     * @param  string|null  $pageUrl  the absolute address of the page the form was sent from
     */
    public function __construct(
        public string $formName,
        public array $fields,
        public Sender $sender,
        public CarbonImmutable $receivedAt,
        public ?string $pageUrl,
    ) {}
}
