<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\DeletePage;
use Made\CmsPackage\Content\Actions\FindFormerAddress;
use Made\CmsPackage\Content\Actions\UpdatePage;
use Made\CmsPackage\Content\Data\PageChanges;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Enums\RedirectOrigin;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

it('finds the newest address a page left that sends its visitors to it', function (): void {
    $page = Page::factory()->published()->at('/teams')->create();
    Redirect::factory()->at('/teams-oud')->toPage($page)->fromPage($page)->origin(RedirectOrigin::Moved)->create();
    Redirect::factory()->at('/teams-overzicht')->toPage($page)->fromPage($page)->origin(RedirectOrigin::Moved)->create();
    Redirect::factory()->at('/clubs')->toPage($page)->create();

    expect(FindFormerAddress::run($page))->toEqual(PagePath::fromString('/teams-overzicht'));
});

it('finds none for a page that never left an address', function (): void {
    $page = Page::factory()->published()->at('/teams')->create();
    Redirect::factory()->at('/clubs')->toPage($page)->create();

    expect(FindFormerAddress::run($page))->toBeNull()
        ->and(FindFormerAddress::run(Page::factory()->published()->at('/jeugd')->create()))->toBeNull();
});

it('never names an address another page left, whose redirect came along when that page was removed', function (): void {
    $about = Page::factory()->published()->at('/over-ons')->create(['title' => 'Over ons', 'slug' => 'over-ons']);
    $teams = Page::factory()->published()->under($about)->at('/over-ons/teams-overzicht')->create(['title' => 'Teams', 'slug' => 'teams-overzicht']);
    UpdatePage::run($teams, new PageChanges(title: 'Teams', slug: 'teams', parentId: $about->id, inMenu: true));

    DeletePage::run($teams->refresh(), $about->id);

    expect(FindFormerAddress::run($about))->toBeNull();
});

it('no longer names an address the page left that sends its visitors elsewhere now', function (): void {
    $about = Page::factory()->published()->at('/over-ons')->create(['title' => 'Over ons', 'slug' => 'over-ons']);
    $teams = Page::factory()->published()->at('/teams-overzicht')->create(['title' => 'Teams', 'slug' => 'teams-overzicht']);
    UpdatePage::run($teams, new PageChanges(title: 'Teams', slug: 'teams', parentId: null, inMenu: true));
    DeletePage::run($teams->refresh(), $about->id);

    expect(FindFormerAddress::run(Page::query()->withTrashed()->findOrFail($teams->id)))->toBeNull();
});
