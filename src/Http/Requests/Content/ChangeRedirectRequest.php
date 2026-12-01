<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Made\CmsPackage\Content\Enums\RedirectFilter;
use Made\CmsPackage\Content\Models\Redirect;
use Made\CmsPackage\Http\Cms\RedirectLinks;
use Made\CmsPackage\Http\Requests\LauncherRequest;

/**
 * A button of a redirect without fields of its own: "Verleng met een maand", "Maak permanent", "Herstellen" and
 * "Ja, weghalen" (design 17.7, 17.8). A refusal goes back to the open redirect.
 */
final class ChangeRedirectRequest extends LauncherRequest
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
        $redirect = $this->route('redirect');

        return RedirectLinks::screen($this->filter(), redirect: $redirect instanceof Redirect ? $redirect->id : null, edit: true, panel: true);
    }
}
