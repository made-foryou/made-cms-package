<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Data;

use Carbon\CarbonImmutable;
use Made\CmsPackage\Forms\Enums\FormState;

/**
 * A form as the overview of the forms lists it.
 */
final readonly class ListedForm
{
    /**
     * @param  int  $fieldCount  the fields a visitor sees, without the removed ones
     * @param  int|null  $createdBy  the editor who made it; null when made from code or when the editor is gone
     * @param  bool  $fromCode  whether the code of the site set it up (SetUpForm)
     * @param  string|null  $recipient  who gets a submission; null when nobody does
     * @param  bool  $confirms  whether a sender can get a confirmation: the form confirms and asks for an e-mail address
     * @param  int  $received  how many submissions it ever got
     * @param  CarbonImmutable|null  $lastAt  when the last came in; null when none did
     * @param  HeldSubmissions|null  $held  the submissions that wait for their mail; null when none do
     */
    public function __construct(
        public int $id,
        public string $name,
        public FormState $state,
        public ?CarbonImmutable $closedAt,
        public int $fieldCount,
        public ?int $createdBy,
        public ?CarbonImmutable $createdAt,
        public bool $fromCode,
        public ?string $recipient,
        public bool $confirms,
        public int $received,
        public ?CarbonImmutable $lastAt,
        public ?HeldSubmissions $held,
    ) {}

    /**
     * Whether an open form has nobody to mail to: what comes in then waits until it goes.
     */
    public function lacksRecipient(): bool
    {
        return $this->state === FormState::Open && $this->recipient === null;
    }

    public function needsAttention(): bool
    {
        return $this->held !== null || $this->lacksRecipient();
    }
}
