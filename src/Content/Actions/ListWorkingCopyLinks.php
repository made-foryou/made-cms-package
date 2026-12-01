<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\PageStrips;
use Made\CmsPackage\Content\Enums\UsageVersion;
use Made\CmsPackage\Content\Models\LinkUsage;
use Made\CmsPackage\Content\Models\Page;

final class ListWorkingCopyLinks
{
    use AsAction;

    /**
     * The places of links on the working copy of a page, in the order the page shows them: by the place of their strip
     * in the working copy, then the place stored first. A place of another version is left out.
     *
     * @param  iterable<LinkUsage>  $usages  places of this page, of any version
     * @return list<LinkUsage>
     */
    public function handle(Page $page, iterable $usages): array
    {
        $version = UsageVersion::workingCopyOf($page);
        $strips = PageStrips::fromArray($page->draft_strips ?? $page->strips);
        $places = [];

        foreach ($usages as $usage) {
            if ($usage->version === $version) {
                $places[] = [$strips->positionOf($usage->strip_id) ?? PHP_INT_MAX, $usage->id, $usage];
            }
        }

        usort($places, static fn (array $a, array $b): int => [$a[0], $a[1]] <=> [$b[0], $b[1]]);

        return array_column($places, 2);
    }
}
