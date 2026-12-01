<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\UsageVersion;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\LinkUsage;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

it('finds the addresses the site uses, to check them', function (): void {
    $published = Link::factory()->create();
    LinkUsage::factory()->create(['link_id' => $published->id]);

    $inDraft = Link::factory()->create();
    LinkUsage::factory()->create(['link_id' => $inDraft->id, 'version' => UsageVersion::Draft, 'page_id' => Page::factory()->create()->id]);

    $redirected = Redirect::factory()->toUrl('https://nttb.example/uitslagen')->create()->link;

    $onlyInBin = Link::factory()->create();
    LinkUsage::factory()->create(['link_id' => $onlyInBin->id, 'page_id' => Page::factory()->create(['deleted_at' => now()])->id]);

    Link::factory()->create();

    $page = Page::factory()->published()->create();
    LinkUsage::factory()->create(['link_id' => Link::factory()->toPage(Page::factory()->create())->create()->id, 'page_id' => $page->id]);

    $email = Link::factory()->create(['kind' => LinkKind::Email, 'url' => null, 'email' => 'info@ttvmerwestad.example', 'target_key' => LinkTarget::from(['email' => 'info@ttvmerwestad.example'])?->key()]);
    LinkUsage::factory()->create(['link_id' => $email->id, 'page_id' => $page->id, 'strip_id' => 'contact']);

    expect(Link::query()->toCheck()->orderBy('id')->get()->modelKeys())
        ->toBe([$published->id, $inDraft->id, $redirected?->id]);
});

it('finds an address once, however many places use it', function (): void {
    $link = Link::factory()->create();
    LinkUsage::factory()->count(2)->create(['link_id' => $link->id]);
    Redirect::factory()->create(['link_id' => $link->id]);

    expect(Link::query()->toCheck()->get()->modelKeys())->toBe([$link->id]);
});
