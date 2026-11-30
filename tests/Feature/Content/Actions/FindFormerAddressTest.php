<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\FindFormerAddress;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Enums\RedirectOrigin;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

it('finds the newest address a page left that sends its visitors to it', function (): void {
    $page = Page::factory()->published()->at('/teams')->create();
    Redirect::factory()->at('/teams-oud')->toPage($page)->origin(RedirectOrigin::Moved)->create();
    Redirect::factory()->at('/teams-overzicht')->toPage($page)->origin(RedirectOrigin::Moved)->create();
    Redirect::factory()->at('/clubs')->toPage($page)->create();

    expect(FindFormerAddress::run($page))->toEqual(PagePath::fromString('/teams-overzicht'));
});

it('finds none for a page that never left an address', function (): void {
    $page = Page::factory()->published()->at('/teams')->create();
    Redirect::factory()->at('/clubs')->toPage($page)->create();

    expect(FindFormerAddress::run($page))->toBeNull()
        ->and(FindFormerAddress::run(Page::factory()->published()->at('/jeugd')->create()))->toBeNull();
});
