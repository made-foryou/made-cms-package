<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Illuminate\Validation\Rule;
use Made\CmsPackage\Content\Data\ForwardChoice;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Enums\RedirectFilter;
use Made\CmsPackage\Content\Enums\RedirectType;
use Made\CmsPackage\Content\Models\NotFoundPath;
use Made\CmsPackage\Http\Cms\RedirectForm;
use Made\CmsPackage\Http\Cms\RedirectLinks;
use Made\CmsPackage\Http\Requests\LauncherRequest;

/**
 * "Doorsturen" of a dead door (design 9.5): "Waarheen?" as a path or an address, and "Voor hoelang?".
 */
final class ForwardNotFoundPathRequest extends LauncherRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'to' => ['required', 'string', 'max:'.LinkTarget::MAX_URL_LENGTH],
            'type' => ['required', 'string', Rule::enum(RedirectType::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'to.*' => RedirectForm::error('to'),
            'type.*' => RedirectForm::error('to'),
        ];
    }

    public function toData(): ForwardChoice
    {
        return new ForwardChoice(
            RedirectForm::address($this->string('to')->toString()) ?? $this->rejectWith('to', RedirectForm::error('to')),
            RedirectType::from($this->string('type')->toString()),
        );
    }

    public function filter(): ?RedirectFilter
    {
        return RedirectLinks::filter($this->input('filter'));
    }

    protected function getRedirectUrl(): string
    {
        $door = $this->route('door');

        return RedirectLinks::screen($this->filter(), door: $door instanceof NotFoundPath ? $door->id : null, panel: true);
    }
}
