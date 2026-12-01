<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Enums\LinkCheckStatus;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\LinkProblem;
use Made\CmsPackage\Content\Enums\LinkStanding;

/**
 * Where a redirect points, as the screen Redirects names it: a page of the tree (in any status), a page in the bin, a
 * page gone for good (neither), or an address with what its last check found.
 */
final readonly class RedirectDestination
{
    public function __construct(
        public LinkKind $kind,
        public ?PageNode $page = null,
        public ?DeletedPage $deleted = null,
        public ?string $url = null,
        public ?LinkCheckStatus $check = null,
        public ?LinkProblem $problem = null,
    ) {}

    /**
     * Whether a visitor reaches it, by the one rule of every destination (LinkStanding).
     */
    public function standing(): LinkStanding
    {
        return LinkStanding::of(
            $this->kind,
            $this->check,
            $this->page?->status,
            $this->kind === LinkKind::Page && $this->page === null && $this->deleted !== null,
        );
    }

    /**
     * Whether the site sends a visitor there at all (the rule of FindLinks): a page while it is published (hidden
     * counts), an address always, also one the check found broken.
     */
    public function opens(): bool
    {
        return ! in_array($this->standing(), [LinkStanding::Draft, LinkStanding::InBin, LinkStanding::Gone], true);
    }

    public function inBin(): bool
    {
        return $this->standing() === LinkStanding::InBin;
    }

    public function gone(): bool
    {
        return $this->standing() === LinkStanding::Gone;
    }

    /**
     * An address the check found broken: the site sends its visitors there, and they do not get the page.
     */
    public function broken(): bool
    {
        return $this->standing() === LinkStanding::Broken;
    }
}
