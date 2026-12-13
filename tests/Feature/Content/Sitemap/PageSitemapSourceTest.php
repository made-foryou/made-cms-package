<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Data\SitemapCandidate;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Sitemap\PageSitemapSource;

/**
 * @return list<SitemapCandidate>
 */
function sitemapCandidates(): array
{
    return iterator_to_array((new PageSitemapSource)->candidates(), false);
}

it('lists the articles a visitor finds next to the pages of the tree, in the order of their addresses', function (): void {
    $overview = newsOverview();
    Page::factory()->published()->at('/over-ons')->create();
    Page::factory()->article($overview)->published()->at('/nieuws/open-dag')->create();
    Page::factory()->article($overview)->published()->at('/nieuws/kampioen')->create();

    $paths = array_map(static fn (SitemapCandidate $candidate): ?string => $candidate->path, sitemapCandidates());

    expect($paths)->toBe(['/nieuws', '/nieuws/kampioen', '/nieuws/open-dag', '/over-ons']);
});

it('gives an article its title and its last publication', function (): void {
    $overview = newsOverview();
    Page::factory()->article($overview)->published()->at('/nieuws/open-dag')->create([
        'title' => 'De *open* dag',
        'published_at' => CarbonImmutable::parse('2026-12-08 10:00:00'),
    ]);

    $article = collect(sitemapCandidates())->firstWhere('path', '/nieuws/open-dag');

    expect($article)->toBeInstanceOf(SitemapCandidate::class)
        ->and($article?->label)->toBe('De *open* dag')
        ->and($article?->lastModified?->equalTo(CarbonImmutable::parse('2026-12-08 10:00:00')))->toBeTrue();
});

it('leaves out an article that is a draft, taken off the site, hidden, not for Google, switched out or deleted', function (): void {
    $overview = newsOverview();
    Page::factory()->article($overview)->at('/nieuws/concept')->create();
    Page::factory()->article($overview)->at('/nieuws/van-de-site')->datedAt(CarbonImmutable::parse('2026-11-01 10:00:00'))->create();
    Page::factory()->article($overview)->published()->at('/nieuws/verborgen')->create(['hidden' => true]);
    Page::factory()->article($overview)->published()->at('/nieuws/noindex')->noindex()->create();
    Page::factory()->article($overview)->published()->at('/nieuws/uit-de-sitemap')->create(['in_sitemap' => false]);
    Page::factory()->article($overview)->published()->at('/nieuws/verwijderd')->create()->delete();

    $paths = array_map(static fn (SitemapCandidate $candidate): ?string => $candidate->path, sitemapCandidates());

    expect($paths)->toBe(['/nieuws']);
});
