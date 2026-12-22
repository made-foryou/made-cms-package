<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Builders;

use Illuminate\Database\Eloquent\Builder;
use Made\CmsPackage\Forms\Enums\FormState;
use Made\CmsPackage\Forms\Models\Form;

/**
 * @extends Builder<Form>
 */
final class FormBuilder extends Builder
{
    /**
     * The form the site finds by this key.
     */
    public function withKey(string $key): self
    {
        return $this->where('key', $key);
    }

    /**
     * The forms that take submissions.
     */
    public function open(): self
    {
        return $this->where('state', FormState::Open->value);
    }

    /**
     * By their key, as the code of a site knows them.
     */
    public function alphabetical(): self
    {
        return $this->orderBy('key');
    }

    /**
     * By their name, as editors know them.
     */
    public function byName(): self
    {
        return $this->orderBy('name')->orderBy('id');
    }

    /**
     * The keys these forms hold.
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
