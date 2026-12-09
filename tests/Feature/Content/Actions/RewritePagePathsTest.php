<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\FindRedirect;
use Made\CmsPackage\Content\Actions\RewritePagePaths;
use Made\CmsPackage\Content\Data\ForwardedAddress;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Enums\RedirectOrigin;
use Made\CmsPackage\Content\Enums\RedirectType;
use Made\CmsPackage\Content\Exceptions\PagePathTooLong;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

function redirectLeftAt(string $path): ?Redirect
{
    return Redirect::query()->atPath(PagePath::fromString($path))->with('link')->first();
}

it('rewrites the address of a page and every page under it', function (): void {
    $about = Page::factory()->at('/over-ons')->create(['slug' => 'over-ons']);
    $team = Page::factory()->under($about)->at('/over-ons/team')->create(['slug' => 'team']);
    $youth = Page::factory()->under($team)->at('/over-ons/team/jeugd')->create(['slug' => 'jeugd']);

    RewritePagePaths::run($about, PagePath::fromString('/vereniging'));

    expect($about->refresh()->route?->path)->toBe('/vereniging')
        ->and($team->refresh()->route?->path)->toBe('/vereniging/team')
        ->and($youth->refresh()->route?->path)->toBe('/vereniging/team/jeugd');
});

it('gives a page without an address one, and leaves no redirect for the address it never had', function (): void {
    $page = Page::factory()->published()->create(['slug' => 'los']);

    $forwarded = RewritePagePaths::run($page, PagePath::fromString('/los'));

    expect($page->refresh()->route?->path)->toBe('/los')
        ->and($forwarded)->toBe([])
        ->and(Redirect::query()->count())->toBe(0);
});

it('leaves a permanent redirect at the old address of every published page, each to its own page', function (): void {
    $editor = Editor::factory()->create();
    $about = Page::factory()->published()->at('/over-ons')->create(['slug' => 'over-ons']);
    $team = Page::factory()->published()->under($about)->at('/over-ons/team')->create(['slug' => 'team']);
    $youth = Page::factory()->published()->under($team)->at('/over-ons/team/jeugd')->create(['slug' => 'jeugd']);

    $forwarded = RewritePagePaths::run($about, PagePath::fromString('/vereniging'), $editor->id);

    expect($forwarded)->toEqual([
        new ForwardedAddress($about->id, PagePath::fromString('/over-ons'), PagePath::fromString('/vereniging')),
        new ForwardedAddress($team->id, PagePath::fromString('/over-ons/team'), PagePath::fromString('/vereniging/team')),
        new ForwardedAddress($youth->id, PagePath::fromString('/over-ons/team/jeugd'), PagePath::fromString('/vereniging/team/jeugd')),
    ]);

    foreach (['/over-ons' => $about, '/over-ons/team' => $team, '/over-ons/team/jeugd' => $youth] as $path => $page) {
        $redirect = redirectLeftAt($path);

        expect($redirect?->type)->toBe(RedirectType::Permanent)
            ->and($redirect?->origin)->toBe(RedirectOrigin::Moved)
            ->and($redirect?->from_page_id)->toBe($page->id)
            ->and($redirect?->created_by)->toBe($editor->id)
            ->and($redirect?->link?->page_id)->toBe($page->id);
    }
});

it('sends a visitor of the old address to the new one', function (): void {
    $about = Page::factory()->published()->at('/over-ons')->create(['slug' => 'over-ons']);
    Page::factory()->published()->under($about)->at('/over-ons/team')->create(['slug' => 'team']);

    RewritePagePaths::run($about, PagePath::fromString('/vereniging'));

    expect(FindRedirect::run(PagePath::fromString('/over-ons/team'))?->page)->toEqual(PagePath::fromString('/vereniging/team'));
});

it('leaves no redirect for a page that was never published, also when a page under it was', function (): void {
    $about = Page::factory()->at('/over-ons')->create(['slug' => 'over-ons']);
    $team = Page::factory()->published()->under($about)->at('/over-ons/team')->create(['slug' => 'team']);

    $forwarded = RewritePagePaths::run($about, PagePath::fromString('/vereniging'));

    expect(redirectLeftAt('/over-ons'))->toBeNull()
        ->and(redirectLeftAt('/over-ons/team')?->link?->page_id)->toBe($team->id)
        ->and(array_map(static fn (ForwardedAddress $address): int => $address->pageId, $forwarded))->toBe([$team->id]);
});

it('leaves a redirect for an article taken off the site, which works again once it is back', function (): void {
    $overview = Page::factory()->published()->at('/nieuws')->create(['slug' => 'nieuws']);
    $article = Page::factory()->article($overview)->datedAt(now()->subWeek())->at('/nieuws/open-dag')->create(['slug' => 'open-dag']);

    RewritePagePaths::run($article, PagePath::fromString('/nieuws/open-dag-2026'));

    expect(redirectLeftAt('/nieuws/open-dag')?->link?->page_id)->toBe($article->id);
});

it('leaves a redirect for a hidden page, which opens at its address', function (): void {
    $page = Page::factory()->published()->hidden()->at('/geheim')->create(['slug' => 'geheim']);

    RewritePagePaths::run($page, PagePath::fromString('/verborgen'));

    expect(redirectLeftAt('/geheim')?->link?->page_id)->toBe($page->id);
});

it('refuses an address too long for a page under it and writes nothing', function (string $to): void {
    $about = Page::factory()->published()->at('/over-ons')->create(['slug' => 'over-ons']);
    $team = Page::factory()->published()->under($about)->at('/over-ons/'.str_repeat('t', 120))->create(['slug' => str_repeat('t', 120)]);

    expect(fn () => RewritePagePaths::run($about, PagePath::fromString($to)))->toThrow(PagePathTooLong::class);

    expect($about->refresh()->route?->path)->toBe('/over-ons')
        ->and($team->refresh()->route?->path)->toBe('/over-ons/'.str_repeat('t', 120))
        ->and(Redirect::query()->count())->toBe(0);
})->with([
    'for the page itself' => ['/'.str_repeat('v', 120).'/'.str_repeat('w', 120).'/'.str_repeat('x', 13)],
    'for a page under it' => ['/'.str_repeat('v', 120).'/'.str_repeat('w', 13)],
]);
