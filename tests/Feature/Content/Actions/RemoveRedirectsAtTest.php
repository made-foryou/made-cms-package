<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Made\CmsPackage\Content\Actions\RemoveRedirectsAt;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Events\RedirectDeleted;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;
use Made\CmsPackage\Content\Models\Route;

it('takes away the redirects at the addresses with their addresses, and keeps their destinations', function (): void {
    Event::fake([RedirectDeleted::class]);
    $page = Page::factory()->published()->at('/lid-worden')->create();
    Redirect::factory()->at('/inschrijven')->toPage($page)->create();
    Redirect::factory()->at('/aanmelden')->toUrl('https://www.nttb.nl')->create();
    $kept = Redirect::factory()->at('/blijft')->toPage($page)->create();

    $removed = DB::transaction(fn (): int => RemoveRedirectsAt::run([PagePath::fromString('/inschrijven'), PagePath::fromString('/Aanmelden'), PagePath::fromString('/lid-worden')]));

    expect($removed)->toBe(2)
        ->and(Redirect::query()->get()->modelKeys())->toBe([$kept->id])
        ->and(Route::query()->orderBy('path')->pluck('path')->all())->toBe(['/blijft', '/lid-worden'])
        ->and(Link::query()->count())->toBe(2);

    Event::assertDispatched(RedirectDeleted::class, 2);
    Event::assertDispatched(RedirectDeleted::class, fn (RedirectDeleted $event): bool => $event->path->value === '/aanmelden');
});

it('asks nothing for no addresses', function (): void {
    DB::enableQueryLog();

    expect(RemoveRedirectsAt::run([]))->toBe(0)
        ->and(DB::getQueryLog())->toBe([]);
});
