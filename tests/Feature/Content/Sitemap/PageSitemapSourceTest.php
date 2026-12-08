<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Data\SitemapCandidate;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Sitemap\PageSitemapSource;

it('lists the pages of the tree and leaves the articles of a collection out', function (): void {
    $overview = newsOverview();
    Page::factory()->article($overview)->published()->at('/nieuws/open-dag')->create();

    $paths = array_map(static fn (SitemapCandidate $candidate): ?string => $candidate->path, iterator_to_array((new PageSitemapSource)->candidates(), false));

    expect($paths)->toBe(['/nieuws']);
});
