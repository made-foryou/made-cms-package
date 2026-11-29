<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\RemoveRobotsRule;
use Made\CmsPackage\Content\Data\SitePrefixes;
use Made\CmsPackage\Content\Enums\SitemapCause;
use Made\CmsPackage\Content\Events\RobotsRuleRemoved;
use Made\CmsPackage\Content\Models\CmsRobotsRule;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Sitemap;
use Made\CmsPackage\Content\Sitemap\SitemapXml;

beforeEach(function (): void {
    config(['app.url' => 'https://ttvmerwestad.nl', 'made-cms-package.sitemap.robots' => []]);
    app()->instance(SitePrefixes::class, new SitePrefixes(['']));
});

it('removes a rule, tells so, and gives back a page that came under it later at once', function (): void {
    Event::fake([RobotsRuleRemoved::class]);
    $editor = Editor::factory()->create();
    $rule = CmsRobotsRule::factory()->create(['path' => '/zoeken']);
    Page::factory()->published()->at('/zoeken')->create(['title' => 'Zoeken']);

    RemoveRobotsRule::run($rule, $editor->id);

    $sitemap = Sitemap::query()->sole();

    expect(CmsRobotsRule::query()->exists())->toBeFalse()
        ->and(SitemapXml::locations($sitemap->xml))->toBe(['https://ttvmerwestad.nl/zoeken'])
        ->and($sitemap->cause)->toBe(SitemapCause::Robots)
        ->and($sitemap->editor_id)->toBe($editor->id);
    Event::assertDispatched(RobotsRuleRemoved::class, fn (RobotsRuleRemoved $event): bool => $event->rule->path === '/zoeken');
});
