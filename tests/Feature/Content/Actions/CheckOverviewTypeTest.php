<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\CheckOverviewType;
use Made\CmsPackage\Content\Exceptions\OverviewPageTaken;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    useCollections();
});

it('lets a page take the overview type while no other page has it', function (): void {
    $page = Page::factory()->at('/nieuws')->create();

    CheckOverviewType::run('nieuwsoverzicht', $page);
    CheckOverviewType::run('nieuwsoverzicht');
})->throwsNoExceptions();

it('refuses the overview type to a page when another page lists the articles already', function (?string $path): void {
    newsOverview();
    $page = $path === null ? null : Page::factory()->at($path)->create();

    expect(fn () => CheckOverviewType::run('nieuwsoverzicht', $page))->toThrow(OverviewPageTaken::class);
})->with(['a new page' => [null], 'another page' => ['/blog']]);

it('lets the overview page keep its own type', function (): void {
    $overview = newsOverview();

    CheckOverviewType::run('nieuwsoverzicht', $overview);
})->throwsNoExceptions();

it('never refuses a type that is no overview type, nor a type the site no longer defines', function (?string $type): void {
    newsOverview();

    CheckOverviewType::run($type);
})->with(['team', 'gone', null])->throwsNoExceptions();
