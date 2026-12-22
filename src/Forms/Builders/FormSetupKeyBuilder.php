<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Builders;

use Illuminate\Database\Eloquent\Builder;
use Made\CmsPackage\Forms\Models\FormSetupKey;

/**
 * @extends Builder<FormSetupKey>
 */
final class FormSetupKeyBuilder extends Builder
{
    /**
     * The note of this key.
     */
    public function withKey(string $key): self
    {
        return $this->where('key', $key);
    }

    /**
     * The keys whose form an editor removed.
     */
    public function removed(): self
    {
        return $this->whereNull('form_id');
    }

    /**
     * The keys these notes hold, in alphabetical order.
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
