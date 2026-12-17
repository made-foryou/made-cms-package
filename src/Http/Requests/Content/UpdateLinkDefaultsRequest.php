<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Made\CmsPackage\Content\Data\LinkOptions;
use Made\CmsPackage\Content\Data\LinkSearch;
use Made\CmsPackage\Content\Enums\LinkRel;
use Made\CmsPackage\Http\Cms\LinksAddress;
use Made\CmsPackage\Http\Requests\LauncherRequest;

/**
 * "Opslaan voor alle 3" of a destination: its ticked boxes, one that is not sent is off. It carries the address of the
 * screen Links to go back to.
 */
final class UpdateLinkDefaultsRequest extends LauncherRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [];
    }

    public function toData(): LinkOptions
    {
        $rel = $this->input('rel');

        return new LinkOptions(
            $this->boolean('new_tab'),
            array_values(array_filter(LinkRel::cases(), static fn (LinkRel $each): bool => is_array($rel) && in_array($each->value, $rel, true))),
        );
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
