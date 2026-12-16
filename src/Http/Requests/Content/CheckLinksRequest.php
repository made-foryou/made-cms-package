<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Made\CmsPackage\Content\Data\LinkSearch;
use Made\CmsPackage\Http\Cms\LinksAddress;
use Made\CmsPackage\Http\Requests\LauncherRequest;

/**
 * "Nu controleren" of one address and "opnieuw controleren" of all: a button without fields of its own, which carries
 * the address of the screen Links to go back to.
 */
final class CheckLinksRequest extends LauncherRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [];
    }

    public function search(): LinkSearch
    {
        return LinksAddress::read($this->request->all());
    }

    public function shown(): int
    {
        return LinksAddress::shown($this->request->all());
    }
}
