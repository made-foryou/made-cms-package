<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Enums\RedirectType;

/**
 * A redirect as the editor saves it: its address within its route group, where it sends its visitors, and for how
 * long (a temporary one up to and including its last day, or without an end).
 */
final readonly class RedirectChanges
{
    public function __construct(
        public PagePath $from,
        public LinkTarget $to,
        public RedirectType $type,
        public ?CarbonImmutable $endsOn = null,
    ) {}
}
