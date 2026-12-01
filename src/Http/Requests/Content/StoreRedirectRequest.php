<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Data\NewRedirect;
use Made\CmsPackage\Content\Enums\RedirectFilter;
use Made\CmsPackage\Content\Enums\RedirectOrigin;
use Made\CmsPackage\Content\Enums\RedirectType;
use Made\CmsPackage\Http\Cms\RedirectForm;
use Made\CmsPackage\Http\Cms\RedirectLinks;
use Made\CmsPackage\Http\Requests\LauncherRequest;

/**
 * "Redirect aanmaken" (design 17.6): a redirect by hand.
 */
final class StoreRedirectRequest extends LauncherRequest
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

    public function toData(): NewRedirect
    {
        $type = RedirectType::from($this->string('type')->toString());

        return new NewRedirect(
            from: RedirectForm::from($this->string('from')->toString()) ?? $this->rejectWith('from', RedirectForm::error('from')),
            to: $this->target(),
            type: $type,
            endsOn: $type === RedirectType::Temporary && $this->filled('ends_on') ? CarbonImmutable::parse($this->string('ends_on')->toString()) : null,
            origin: RedirectOrigin::Manual,
            editorId: $this->editorId(),
        );
    }

    public function filter(): ?RedirectFilter
    {
        return RedirectLinks::filter($this->input('filter'));
    }

    protected function getRedirectUrl(): string
    {
        return RedirectLinks::screen($this->filter(), new: true, panel: true);
    }

    private function target(): LinkTarget
    {
        $target = $this->string('to_kind')->toString() === RedirectForm::PAGE
            ? LinkTarget::page($this->integer('page'))
            : RedirectForm::address($this->string('address')->toString());

        return $target ?? $this->rejectWith('address', RedirectForm::error('to'));
    }
}
