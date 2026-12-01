<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * The links on the working copy of a page and the redirects to it (DescribePageLinks), for the card "Links van en naar
 * deze pagina". Every place counts once: a broken one only as broken, an email or a phone number not at all.
 */
final readonly class PageLinkOverview
{
    /**
     * @param  int  $site  places that link to a page or an address of the site itself (LinkScope::Site)
     * @param  int  $elsewhere  places that link to another site
     * @param  list<string>  $domains  the domains of those other sites, each once, in the order of the page
     * @param  int  $broken  places a visitor misses (LinkStanding::isBroken())
     * @param  BrokenLink|null  $firstBroken  the first of those in the order of the page
     * @param  list<IncomingRedirect>  $redirects  the redirects to the page, the most used first
     */
    public function __construct(
        public int $site,
        public int $elsewhere,
        public array $domains,
        public int $broken,
        public ?BrokenLink $firstBroken,
        public array $redirects,
    ) {}

    public function hasLinks(): bool
    {
        return $this->site + $this->elsewhere + $this->broken > 0;
    }

    /**
     * How often the redirects to the page were used together.
     */
    public function uses(): int
    {
        return array_sum(array_map(static fn (IncomingRedirect $redirect): int => $redirect->uses, $this->redirects));
    }
}
