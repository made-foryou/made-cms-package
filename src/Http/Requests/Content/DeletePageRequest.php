<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Made\CmsPackage\Http\Requests\LauncherRequest;

/**
 * The page the visitors of a page that goes are sent to (destination, empty for none), and a refusal of the action
 * as an error on the screen.
 */
final class DeletePageRequest extends LauncherRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'destination' => ['nullable', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'destination.*' => $this->error('destination_invalid'),
        ];
    }

    public function destinationId(): ?int
    {
        return $this->filled('destination') ? $this->integer('destination') : null;
    }

    protected function error(string $key): string
    {
        return (string) __('made-cms-package::pages.errors.'.$key);
    }
}
