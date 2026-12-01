<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\PageStatus;

/**
 * Where a redirect points, as the screen Redirects names it: a page of the tree (in any status), a page in the bin, a
 * page gone for good (neither), or an address.
 */
final readonly class RedirectDestination
{
    public function __construct(
        public LinkKind $kind,
        public ?PageNode $page = null,
        public ?DeletedPage $deleted = null,
        public ?string $url = null,
    ) {}

    /**
     * Whether a visitor gets there: a page while it is published (hidden counts), an address always.
     */
    public function opens(): bool
    {
        return $this->kind !== LinkKind::Page || $this->page?->status === PageStatus::Published;
    }

    public function inBin(): bool
    {
        return $this->kind === LinkKind::Page && $this->page === null && $this->deleted !== null;
    }

    public function gone(): bool
    {
        return $this->kind === LinkKind::Page && $this->page === null && $this->deleted === null;
    }
}
