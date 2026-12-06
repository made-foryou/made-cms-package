<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Made\CmsPackage\Content\Data\PageSearch;
use Made\CmsPackage\Http\Cms\PagesAddress;
use Made\CmsPackage\Http\Requests\LauncherRequest;

/**
 * The address of the pages screen: what it searches and filters (PagesAddress). A screen never refuses its address:
 * what it does not know is left out.
 */
final class ShowPagesRequest extends LauncherRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [];
    }

    public function toData(): PageSearch
    {
        return PagesAddress::read($this->query());
    }
}
