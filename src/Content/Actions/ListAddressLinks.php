<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\AddressOnSite;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\SitePrefixes;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Models\Link;

final class ListAddressLinks
{
    use AsAction;

    public function __construct(
        private readonly SitePrefixes $prefixes,
    ) {}

    /**
     * The destinations that are exactly an address of the site outside any route group: typed as a path or as a full
     * address of the site, with or without www, in any capitals or encoding, never with a query or an anchor (they mean
     * more than the address) or under a prefix (its language would get lost). What ResolveLink keeps as typed, so one
     * address may have several. The rule needs PHP, so it reads every address destination once.
     *
     * @return list<Link>
     */
    public function handle(PagePath $path): array
    {
        return array_values(Link::query()->ofKind(LinkKind::Address)->orderBy('id')->get()
            ->filter(fn (Link $link): bool => $this->isExactly($link, $path))
            ->all());
    }

    private function isExactly(Link $link, PagePath $path): bool
    {
        $url = (string) $link->url;

        if (preg_match('/[?#]/', $url) === 1) {
            return false;
        }

        $address = AddressOnSite::of($url, $this->prefixes);

        return $address !== null && $address->prefix === '' && $address->path->value === $path->value;
    }
}
