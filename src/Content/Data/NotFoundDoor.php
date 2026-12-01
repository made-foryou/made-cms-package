<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Enums\AttentionSeverity;
use Made\CmsPackage\Content\Enums\VisitSource;

/**
 * An address visitors found no page at in the window (RateNotFoundPath), with how it weighs and a proposed destination.
 */
final readonly class NotFoundDoor
{
    /**
     * @param  array<string, int>  $hitsPerSource  the visits in the window per source, by its value
     */
    public function __construct(
        public int $id,
        public PagePath $path,
        public AttentionSeverity $severity,
        public array $hitsPerSource,
        public CarbonImmutable $firstSeenAt,
        public CarbonImmutable $lastSeenAt,
        public ?RedirectSuggestion $suggestion = null,
    ) {}

    public function hits(): int
    {
        return array_sum($this->hitsPerSource);
    }

    public function hitsFrom(VisitSource ...$sources): int
    {
        return array_sum(array_map(fn (VisitSource $source): int => $this->hitsPerSource[$source->value] ?? 0, $sources));
    }

    public function people(): int
    {
        return $this->hitsFrom(...VisitSource::people());
    }
}
