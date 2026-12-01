<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\AddressOnSite;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\RedirectsByPath;
use Made\CmsPackage\Content\Data\RedirectTrace;
use Made\CmsPackage\Content\Data\SitePrefixes;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\RedirectType;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Redirect;

final class TraceRedirect
{
    use AsAction;

    /** The most redirects it passes; a browser gives up long before. */
    public const int MAX_HOPS = 10;

    public function __construct(
        private readonly SitePrefixes $prefixes,
    ) {}

    /**
     * Follows a destination through the redirects of the site: as long as it is an address of the site at which a
     * permanent redirect stands, the destination of that redirect comes next. It stops at a destination that is no
     * such address (a page, an address elsewhere, a path without a redirect), at a temporary redirect, which may end,
     * at an address under the prefix of a route group, whose language would get lost on the way, at an address it
     * passed or started from (a loop), and after MAX_HOPS. It only reads.
     *
     * @param  RedirectsByPath|null  $known  the redirects of the site read already, for a list of them; a write reads
     *                                       them under its own lock and passes none
     */
    public function handle(Link $start, ?PagePath $from = null, ?RedirectsByPath $known = null): RedirectTrace
    {
        $link = $start;
        $hops = [];
        $passed = $from === null ? [] : [$from->value => true];

        while (count($hops) < self::MAX_HOPS) {
            $address = $link->kind === LinkKind::Address ? AddressOnSite::of((string) $link->url, $this->prefixes) : null;

            if ($address === null || $address->prefix !== '') {
                break;
            }

            if (isset($passed[$address->path->value])) {
                return new RedirectTrace($hops, $link, true);
            }

            $next = $known === null ? Redirect::query()->atPath($address->path)->with('link')->first() : $known->at($address->path);

            if ($next?->link === null || $next->type !== RedirectType::Permanent) {
                break;
            }

            $passed[$address->path->value] = true;
            $hops[] = $address->path;
            $link = $next->link;
        }

        return new RedirectTrace($hops, $link, false);
    }
}
