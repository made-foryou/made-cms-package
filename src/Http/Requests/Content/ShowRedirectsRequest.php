<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Made\CmsPackage\Content\Data\RedirectSearch;
use Made\CmsPackage\Http\Cms\RedirectLinks;
use Made\CmsPackage\Http\Requests\LauncherRequest;

/**
 * The address of the screen Redirects: the filter and what the panel opens. A screen never refuses its address: what
 * it does not know is left out.
 */
final class ShowRedirectsRequest extends LauncherRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [];
    }

    public function toData(): RedirectSearch
    {
        return new RedirectSearch(
            filter: RedirectLinks::filter($this->query('filter')),
            doorId: $this->id('door'),
            redirectId: $this->id('redirect'),
            new: $this->text('new') === '1',
        );
    }

    /**
     * Whether the form of a chain opens instead of "Herstellen" (design 17.8).
     */
    public function editing(): bool
    {
        return $this->text('edit') === '1';
    }

    private function id(string $key): ?int
    {
        $id = filter_var($this->text($key), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $id === false ? null : $id;
    }

    private function text(string $key): string
    {
        $value = $this->query($key);

        return is_string($value) ? $value : '';
    }
}
