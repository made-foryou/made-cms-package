<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\ListLinkReferences;
use Made\CmsPackage\Content\Data\ReferringPage;
use Made\CmsPackage\Content\Enums\UsageVersion;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\LinkUsage;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

it('says which pages link to any of several destinations, how often and which redirects go there', function (): void {
    [$path, $host] = [Link::factory()->create(['url' => '/lid-worden-oud']), Link::factory()->create(['url' => 'https://ttvmerwestad.nl/lid-worden-oud'])];
    $times = Page::factory()->create(['title' => 'Trainingstijden']);
    $home = Page::factory()->create(['title' => 'Home']);
    $binned = Page::factory()->create(['title' => 'Oud']);
    $left = Page::factory()->create(['title' => 'Overgeslagen']);
    LinkUsage::factory()->create(['link_id' => $path->id, 'page_id' => $times->id, 'strip_id' => 's1', 'field' => 'knop.link']);
    LinkUsage::factory()->create(['link_id' => $path->id, 'page_id' => $times->id, 'strip_id' => 's1', 'field' => 'knop.link', 'version' => UsageVersion::Draft]);
    LinkUsage::factory()->create(['link_id' => $host->id, 'page_id' => $home->id]);
    LinkUsage::factory()->create(['link_id' => $host->id, 'page_id' => $binned->id]);
    LinkUsage::factory()->create(['link_id' => $path->id, 'page_id' => $left->id]);
    $binned->delete();
    Redirect::factory()->state(['link_id' => $path->id])->create();
    Redirect::factory()->state(['link_id' => $host->id])->create();
    Redirect::factory()->create();

    $references = ListLinkReferences::run([$path, $host], except: [$left->id]);

    expect(array_map(static fn (ReferringPage $page): string => $page->title, $references->pages))->toBe(['Home', 'Trainingstijden'])
        ->and($references->links)->toBe(2)
        ->and($references->redirects)->toBe(2)
        ->and(ListLinkReferences::run([])->isEmpty())->toBeTrue();
});
