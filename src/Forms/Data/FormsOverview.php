<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Data;

use Made\CmsPackage\Forms\Enums\FormState;

/**
 * Every form of the site and how the forms stand together.
 */
final readonly class FormsOverview
{
    /**
     * @param  list<ListedForm>  $open  the forms that take submissions, the one that got something last first
     * @param  list<ListedForm>  $rest  the closed forms, the one that closed last first, and then the drafts
     * @param  int  $receivedThisMonth  how many submissions came in since the first of this month
     * @param  int  $formsWithSubmissionsThisMonth  how many forms those came in through
     * @param  string|null  $defaultAddress  where a form without an address of its own mails to; null when there is none mail can go to
     */
    public function __construct(
        public array $open,
        public array $rest,
        public int $receivedThisMonth,
        public int $formsWithSubmissionsThisMonth,
        public ?string $defaultAddress,
    ) {}

    /**
     * @return list<ListedForm>
     */
    public function all(): array
    {
        return [...$this->open, ...$this->rest];
    }

    /**
     * The form with this id; null when there is none (any more).
     */
    public function find(int $id): ?ListedForm
    {
        return array_find($this->all(), static fn (ListedForm $form): bool => $form->id === $id);
    }

    public function inState(FormState $state): int
    {
        return count(array_filter($this->all(), static fn (ListedForm $form): bool => $form->state === $state));
    }

    /**
     * @return list<ListedForm>
     */
    public function withAttention(): array
    {
        return array_values(array_filter($this->all(), static fn (ListedForm $form): bool => $form->needsAttention()));
    }

    /**
     * The editors who made these forms, for their names.
     *
     * @return list<int>
     */
    public function editors(): array
    {
        return array_values(array_unique(array_filter(array_map(static fn (ListedForm $form): ?int => $form->createdBy, $this->all()), is_int(...))));
    }
}
