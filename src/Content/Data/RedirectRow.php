<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Enums\RedirectOrigin;
use Made\CmsPackage\Content\Enums\RedirectStanding;
use Made\CmsPackage\Content\Enums\RedirectType;

/**
 * A redirect of the screen Redirects: where it points and where its visitors end up, how it stands, how it came about
 * and how much it was used.
 */
final readonly class RedirectRow
{
    /**
     * @param  list<PagePath>  $hops  the addresses with a redirect its visitors pass on the way (TraceRedirect)
     * @param  int  $uses  how often it sent visitors on in the window
     * @param  int  $notFound  how often visitors found a dead door at its address in the window
     * @param  bool  $idle  nobody used it for a year
     * @param  string|null  $formerTitle  the name of the page whose address it was, while the site knows it
     */
    public function __construct(
        public int $id,
        public PagePath $from,
        public RedirectType $type,
        public RedirectOrigin $origin,
        public RedirectStanding $standing,
        public RedirectDestination $destination,
        public RedirectDestination $end,
        public array $hops,
        public ?CarbonImmutable $endsOn,
        public CarbonImmutable $createdAt,
        public ?int $createdBy,
        public ?CarbonImmutable $lastUsedAt,
        public int $uses,
        public int $notFound,
        public bool $idle,
        public ?string $formerTitle,
    ) {}
}
