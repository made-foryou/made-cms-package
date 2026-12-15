<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\LinkStanding;
use Made\CmsPackage\Content\Models\Link;

/**
 * What a visitor misses at a broken link, for the words of `links.problems.*`: the address, or the name of a page in
 * the bin ('' for a page or a file gone for good), and why (a LinkProblem of an address, "file_gone" for a file, else
 * the LinkStanding of the page).
 */
final readonly class BrokenLink
{
    public function __construct(
        public string $target,
        public string $problem,
    ) {}

    /**
     * Of a destination loaded with its page, also one in the bin (LinkUsageBuilder::withDestinations()).
     */
    public static function of(Link $link): self
    {
        $standing = LinkStanding::ofLink($link);

        $stripOnPage = $link->kind === LinkKind::Strip && $link->page !== null;

        return new self(
            match (true) {
                $standing === LinkStanding::InBin, $stripOnPage => (string) $link->page?->title,
                $standing === LinkStanding::Gone => '',
                default => (string) $link->url,
            },
            match (true) {
                $link->kind === LinkKind::File => 'file_gone',
                $stripOnPage && in_array($standing, [LinkStanding::Hidden, LinkStanding::Gone], true) => 'strip_'.$standing->value,
                $standing === LinkStanding::Broken => $link->check_reason->value ?? $standing->value,
                default => $standing->value,
            },
        );
    }
}
