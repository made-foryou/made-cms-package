<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Enums\RedirectOrigin;
use Made\CmsPackage\Content\Enums\RedirectType;

/**
 * A redirect to make: the address within its route group, where it sends its visitors, for how long (a temporary one
 * up to and including its last day, or without an end), how it came about, who makes it and the page whose address it
 * was (the page that moved away from it or was removed; null when it came about otherwise).
 */
final readonly class NewRedirect
{
    public function __construct(
        public PagePath $from,
        public LinkTarget $to,
        public RedirectType $type = RedirectType::Permanent,
        public ?CarbonImmutable $endsOn = null,
        public RedirectOrigin $origin = RedirectOrigin::Manual,
        public ?int $editorId = null,
        public ?int $fromPageId = null,
    ) {}
}
