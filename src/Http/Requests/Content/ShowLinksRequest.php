<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Made\CmsPackage\Content\Data\LinkSearch;
use Made\CmsPackage\Http\Cms\LinksAddress;
use Made\CmsPackage\Http\Requests\LauncherRequest;

/**
 * The address of the screen Links: the view, the filter and what is open. A screen never refuses its address: what it
 * does not know is left out (LinksAddress).
 */
final class ShowLinksRequest extends LauncherRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [];
    }

    public function toData(): LinkSearch
    {
        return LinksAddress::read($this->query->all());
    }

    public function shown(): int
    {
        return LinksAddress::shown($this->query->all());
    }
}
