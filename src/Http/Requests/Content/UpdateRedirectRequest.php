<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Data\RedirectChanges;
use Made\CmsPackage\Content\Enums\RedirectFilter;
use Made\CmsPackage\Content\Enums\RedirectType;
use Made\CmsPackage\Content\Models\Redirect;
use Made\CmsPackage\Http\Cms\RedirectForm;
use Made\CmsPackage\Http\Cms\RedirectLinks;
use Made\CmsPackage\Http\Requests\LauncherRequest;

/**
 * "Opslaan" of a redirect (design 17.7): the same fields as a new one.
 */
final class UpdateRedirectRequest extends LauncherRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return RedirectForm::rules();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return RedirectForm::messages();
    }

    public function toData(): RedirectChanges
    {
        $type = RedirectType::from($this->string('type')->toString());

        return new RedirectChanges(
            from: RedirectForm::from($this->string('from')->toString()) ?? $this->rejectWith('from', RedirectForm::error('from')),
            to: $this->target(),
            type: $type,
            endsOn: $type === RedirectType::Temporary && $this->filled('ends_on') ? CarbonImmutable::parse($this->string('ends_on')->toString()) : null,
        );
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

    private function target(): LinkTarget
    {
        $target = $this->string('to_kind')->toString() === RedirectForm::PAGE
            ? LinkTarget::page($this->integer('page'))
            : RedirectForm::address($this->string('address')->toString());

        return $target ?? $this->rejectWith('address', RedirectForm::error('to'));
    }
}
