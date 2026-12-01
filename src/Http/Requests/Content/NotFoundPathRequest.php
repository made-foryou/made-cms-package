<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Made\CmsPackage\Content\Enums\RedirectFilter;
use Made\CmsPackage\Http\Cms\RedirectLinks;
use Made\CmsPackage\Http\Requests\LauncherRequest;

/**
 * "Negeren" and "Terughalen" of a dead door (design 9.5, 17.9): no fields, only the filter to come back to.
 */
final class NotFoundPathRequest extends LauncherRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [];
    }

    public function filter(): ?RedirectFilter
    {
        return RedirectLinks::filter($this->input('filter'));
    }

    protected function getRedirectUrl(): string
    {
        return RedirectLinks::screen($this->filter(), panel: true);
    }
}
