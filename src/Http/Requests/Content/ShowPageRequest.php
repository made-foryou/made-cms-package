<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Made\CmsPackage\Http\Cms\RemovalAddress;
use Made\CmsPackage\Http\Requests\LauncherRequest;

/**
 * The address of the screen of a page: the step of removing it that is open and the destination chosen for its
 * visitors (RemovalAddress). A screen never refuses its address: what it does not know is left out.
 */
final class ShowPageRequest extends LauncherRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * The step of removing the page that is open; null when none is.
     */
    public function removalStep(): ?string
    {
        return RemovalAddress::step($this->query());
    }

    /**
     * The destination chosen for the visitors of the page: the id of a page, RemovalAddress::NONE for none, null when
     * none was chosen or it cannot be read.
     */
    public function removalChoice(): int|string|null
    {
        return RemovalAddress::choice($this->query());
    }
}
