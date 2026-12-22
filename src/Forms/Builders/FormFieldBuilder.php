<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Builders;

use Illuminate\Database\Eloquent\Builder;
use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Models\FormField;

/**
 * @extends Builder<FormField>
 */
final class FormFieldBuilder extends Builder
{
    /**
     * Every field of one form, also the fields it removed.
     */
    public function ofForm(int $formId): self
    {
        return $this->where('form_id', $formId);
    }

    /**
     * The fields that are in their form: not removed.
     */
    public function current(): self
    {
        return $this->whereNull('removed_at');
    }

    /**
     * The fields of one kind.
     */
    public function ofKind(FieldKind $kind): self
    {
        return $this->where('kind', $kind->value);
    }

    /**
     * How many of these fields each form has.
     *
     * @return array<int, int> by the id of the form
     */
    public function countPerForm(): array
    {
        $counts = [];

        foreach ($this->toBase()->selectRaw('form_id, count(*) as fields')->groupBy('form_id')->orderBy('form_id')->get() as $row) {
            $counts[(int) $row->form_id] = (int) $row->fields;
        }

        return $counts;
    }

    /**
     * The order of the form: by place, the first made first for the same place.
     */
    public function inOrder(): self
    {
        return $this->orderBy('position')->orderBy('id');
    }

    /**
     * The keys these fields hold.
     *
     * @return list<string>
     */
    public function keys(): array
    {
        /** @var list<string> $keys */
        $keys = $this->orderBy('key')->pluck('key')->all();

        return $keys;
    }
}
