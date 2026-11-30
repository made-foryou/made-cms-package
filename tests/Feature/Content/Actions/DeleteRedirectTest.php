<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Made\CmsPackage\Content\Actions\DeleteRedirect;
use Made\CmsPackage\Content\Events\RedirectDeleted;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Redirect;
use Made\CmsPackage\Content\Models\Route;

it('takes a redirect away with its address and keeps its destination', function (): void {
    Event::fake([RedirectDeleted::class]);
    $redirect = Redirect::factory()->at('/zomeractie')->toUrl('https://www.nttb.nl')->create();

    DeleteRedirect::run($redirect);

    expect(Redirect::query()->count())->toBe(0)
        ->and(Route::query()->count())->toBe(0)
        ->and(Link::query()->count())->toBe(1);

    Event::assertDispatched(RedirectDeleted::class, fn (RedirectDeleted $event): bool => $event->path->value === '/zomeractie');
});
