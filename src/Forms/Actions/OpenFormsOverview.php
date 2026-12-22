<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Actions;

use Carbon\CarbonImmutable;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Forms\Data\FormsOverview;
use Made\CmsPackage\Forms\Data\ListedForm;
use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Enums\FormState;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormField;
use Made\CmsPackage\Forms\Models\FormSetupKey;
use Made\CmsPackage\Forms\Models\FormTally;
use Made\CmsPackage\Support\MailAddress;

/**
 * What the screen of the forms shows: every form with how it stands, who gets what it takes, how much came in and what
 * waits for its mail. Facts and ids only, and nothing a visitor sent.
 */
final class OpenFormsOverview
{
    use AsAction;

    public function handle(): FormsOverview
    {
        $forms = $this->listed();
        $default = FindDefaultFormAddress::run();
        $thisMonth = FormTally::query()->received()->since(CarbonImmutable::now()->startOfMonth())->summaryPerForm();

        $open = array_values(array_filter($forms, static fn (ListedForm $form): bool => $form->state === FormState::Open));
        $closed = array_values(array_filter($forms, static fn (ListedForm $form): bool => $form->state === FormState::Closed));
        $drafts = array_values(array_filter($forms, static fn (ListedForm $form): bool => $form->state === FormState::Draft));

        return new FormsOverview(
            open: $this->latestFirst($open, static fn (ListedForm $form): ?CarbonImmutable => $form->lastAt),
            rest: [...$this->latestFirst($closed, static fn (ListedForm $form): ?CarbonImmutable => $form->closedAt), ...$drafts],
            receivedThisMonth: array_sum(array_column($thisMonth, 'count')),
            formsWithSubmissionsThisMonth: count($thisMonth),
            defaultAddress: $default !== null && MailAddress::isValid($default) ? $default : null,
        );
    }

    /**
     * @return list<ListedForm> by name
     */
    private function listed(): array
    {
        $fieldCounts = FormField::query()->current()->countPerForm();
        $askingAddress = FormField::query()->current()->ofKind(FieldKind::Email)->countPerForm();
        $received = FormTally::query()->received()->summaryPerForm();
        $held = ListHeldSubmissions::run();
        $fromCode = array_flip(FormSetupKey::query()->formIds());
        $listed = [];

        foreach (Form::query()->byName()->get() as $form) {
            $listed[] = new ListedForm(
                id: $form->id,
                name: $form->name,
                state: $form->state,
                closedAt: $form->closed_at,
                fieldCount: $fieldCounts[$form->id] ?? 0,
                createdBy: $form->created_by,
                createdAt: $form->created_at,
                fromCode: isset($fromCode[$form->id]),
                recipient: FindFormRecipient::run($form),
                confirms: $form->confirms && isset($askingAddress[$form->id]),
                received: $received[$form->id]['count'] ?? 0,
                lastAt: $received[$form->id]['lastAt'] ?? null,
                held: $held[$form->id] ?? null,
            );
        }

        return $listed;
    }

    /**
     * The form with the latest moment first, the forms without one last and by name.
     *
     * @param  list<ListedForm>  $forms  by name
     * @param  callable(ListedForm): (CarbonImmutable|null)  $moment
     * @return list<ListedForm>
     */
    private function latestFirst(array $forms, callable $moment): array
    {
        usort($forms, static fn (ListedForm $a, ListedForm $b): int => ($moment($b)?->getTimestamp() ?? 0) <=> ($moment($a)?->getTimestamp() ?? 0));

        return $forms;
    }
}
