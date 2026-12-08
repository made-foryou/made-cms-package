<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Made\CmsPackage\Content\Data\NewsSearch;
use Made\CmsPackage\Http\Cms\NewsAddress;
use Made\CmsPackage\Http\Requests\LauncherRequest;

/**
 * The address of the news screen: what it searches and filters, and how many articles it shows (NewsAddress). A
 * screen never refuses its address: what it does not know is left out.
 */
final class ShowNewsRequest extends LauncherRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [];
    }

    public function toData(): NewsSearch
    {
        return NewsAddress::read($this->query());
    }

    public function shown(): int
    {
        return NewsAddress::shown($this->query());
    }
}
