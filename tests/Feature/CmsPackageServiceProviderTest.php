<?php

declare(strict_types=1);

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Http\Kernel as FoundationKernel;
use Illuminate\Foundation\Http\Middleware\InvokeDeferredCallbacks;
use Illuminate\Routing\Router;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event as EventFacade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\Compilers\BladeCompiler;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\CmsPackageServiceProvider;
use Made\CmsPackage\Content\Collections\Collections;
use Made\CmsPackage\Content\Data\EditMode;
use Made\CmsPackage\Content\Events\PageDeleted;
use Made\CmsPackage\Content\Events\PageMetaUpdated;
use Made\CmsPackage\Content\Events\PageMoved;
use Made\CmsPackage\Content\Events\PagePublished;
use Made\CmsPackage\Content\Events\PageRestored;
use Made\CmsPackage\Content\Events\PageTakenOffline;
use Made\CmsPackage\Content\Events\PageUpdated;
use Made\CmsPackage\Content\Events\PageVisibilityChanged;
use Made\CmsPackage\Content\Listeners\RebuildSitemaps;
use Made\CmsPackage\Content\Menus\Menus;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;
use Made\CmsPackage\Content\PageTypes\PageTypes;
use Made\CmsPackage\Content\Strips\StripType;
use Made\CmsPackage\Content\Strips\StripTypes;
use Made\CmsPackage\Http\Middleware\InjectLauncher;
use Made\CmsPackage\Tests\Fixtures\PageTypes\NewsOverviewPage;

it('merges the package config', function (): void {
    expect(config('made-cms-package.routes.prefix'))->toBe('made-cms')
        ->and(config('made-cms-package.routes.middleware'))->toBe(['web'])
        ->and(config('made-cms-package.auth.guard'))->toBe('made-cms')
        ->and(config('made-cms-package.auth.remember_days'))->toBe(30)
        ->and(config('made-cms-package.login_code.length'))->toBe(6)
        ->and(config('made-cms-package.login_code.ttl_minutes'))->toBe(10)
        ->and(config('made-cms-package.login_code.max_attempts'))->toBe(5)
        ->and(config('made-cms-package.mail.from_name'))->toBe('Made CMS')
        ->and(config('made-cms-package.mail.help_url'))->toBeNull()
        ->and(config('made-cms-package.two_factor.window'))->toBe(1)
        ->and(config('made-cms-package.two_factor.recovery_codes'))->toBe(8)
        ->and(config('made-cms-package.launcher.enabled'))->toBeTrue()
        ->and(config('made-cms-package.launcher.allowed_ips'))->toBe([])
        ->and(config('made-cms-package.launcher.locale'))->toBe('nl')
        ->and(config('made-cms-package.launcher.except'))->toBe(['nova*', 'telescope*', 'horizon*', 'pulse*'])
        ->and(config('made-cms-package.strips.path'))->toBe(app_path('Cms/Strips'))
        ->and(config('made-cms-package.strips.namespace'))->toBe('App\\Cms\\Strips')
        ->and(config('made-cms-package.strips.categories'))->toBe([])
        ->and(config('made-cms-package.page_types.path'))->toBe(app_path('Cms/PageTypes'))
        ->and(config('made-cms-package.page_types.namespace'))->toBe('App\\Cms\\PageTypes')
        ->and(config('made-cms-package.collections.path'))->toBe(app_path('Cms/Collections'))
        ->and(config('made-cms-package.collections.namespace'))->toBe('App\\Cms\\Collections')
        ->and(config('made-cms-package.media.disk'))->toBe('public')
        ->and(config('made-cms-package.media.max_upload_kb'))->toBe(25600)
        ->and(config('made-cms-package.media.allowed_mimes'))->toBe([
            'image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/svg+xml', 'application/pdf', 'video/mp4',
        ])
        ->and(config('made-cms-package.media.image.driver'))->toBe('gd')
        ->and(config('made-cms-package.media.image.max_width'))->toBe(1920)
        ->and(config('made-cms-package.media.image.format'))->toBe('webp')
        ->and(config('made-cms-package.media.image.quality'))->toBe(82)
        ->and(config('made-cms-package.links.check'))->toBe(['enabled' => true, 'at' => '03:10', 'timeout' => 10, 'concurrency' => 5])
        ->and(config('made-cms-package.forms.mail_to'))->toBeNull();
});

it('builds the strip type catalogue once from the configured folder', function (): void {
    config([
        'made-cms-package.strips.path' => __DIR__.'/../Fixtures/Strips/Valid',
        'made-cms-package.strips.namespace' => 'Made\\CmsPackage\\Tests\\Fixtures\\Strips\\Valid',
    ]);

    $catalogue = app(StripTypes::class);

    expect($catalogue->has('hero'))->toBeTrue()
        ->and($catalogue->has('cards'))->toBeTrue()
        ->and(app(StripTypes::class))->toBe($catalogue);
});

it('orders the categories of the catalogue as the site lists them, the others by name', function (array $categories, array $keys): void {
    config([
        'made-cms-package.strips.path' => __DIR__.'/../Fixtures/Strips/Categorised',
        'made-cms-package.strips.namespace' => 'Made\\CmsPackage\\Tests\\Fixtures\\Strips\\Categorised',
        'made-cms-package.strips.categories' => $categories,
    ]);

    expect(array_map(static fn (StripType $type): string => $type->key(), app(StripTypes::class)->all()))->toBe($keys);
})->with([
    'none listed' => [[], ['contact', 'intro']],
    'listed' => [['Kop van de pagina', 'Contact'], ['intro', 'contact']],
]);

it('has an empty catalogue while the site has no strip types', function (): void {
    expect(app(StripTypes::class)->all())->toBe([]);
});

it('builds the page type catalogue once from the configured folder, against the strip types', function (): void {
    config([
        'made-cms-package.strips.path' => __DIR__.'/../Fixtures/Strips/Valid',
        'made-cms-package.strips.namespace' => 'Made\\CmsPackage\\Tests\\Fixtures\\Strips\\Valid',
        'made-cms-package.page_types.path' => __DIR__.'/../Fixtures/PageTypes/Valid',
        'made-cms-package.page_types.namespace' => 'Made\\CmsPackage\\Tests\\Fixtures\\PageTypes\\Valid',
    ]);

    $catalogue = app(PageTypes::class);

    expect($catalogue->has('team'))->toBeTrue()
        ->and($catalogue->has('landing'))->toBeTrue()
        ->and(app(PageTypes::class))->toBe($catalogue);
});

it('has no page types while the site defines none', function (): void {
    expect(app(PageTypes::class)->all())->toBe([]);
});

it('builds the collection catalogue once from the configured folder, against the page types', function (): void {
    useStripTypes();
    usePageTypesWith(new NewsOverviewPage);
    config([
        'made-cms-package.collections.path' => __DIR__.'/../Fixtures/Collections/Valid',
        'made-cms-package.collections.namespace' => 'Made\\CmsPackage\\Tests\\Fixtures\\Collections\\Valid',
    ]);

    $catalogue = app(Collections::class);

    expect($catalogue->has('nieuws'))->toBeTrue()
        ->and(app(Collections::class))->toBe($catalogue);
});

it('has no collections while the site defines none', function (): void {
    expect(app(Collections::class)->all())->toBe([]);
});

it('builds the menus of the site once from the config', function (): void {
    config(['made-cms-package.menus' => ['footer' => 'Footermenu']]);

    $menus = app(Menus::class);

    expect($menus->find('footer')->name)->toBe('Footermenu')
        ->and(app(Menus::class))->toBe($menus);
});

it('has only the main menu while the site names no other', function (): void {
    expect(app(Menus::class)->all())->toBe([])
        ->and(app(Menus::class)->has(Menus::MAIN))->toBeTrue();
});

it('binds the edit mode off', function (): void {
    expect(app(EditMode::class)->active)->toBeFalse();
});

it('forgets the edit mode of a request with the scoped instances', function (): void {
    app()->instance(EditMode::class, EditMode::on());

    app()->forgetScopedInstances();

    expect(app(EditMode::class)->active)->toBeFalse();
});

it('registers its own session guard and editor provider next to the host guards', function (): void {
    expect(config('auth.guards.made-cms'))->toBe(['driver' => 'session', 'provider' => 'made-cms'])
        ->and(config('auth.providers.made-cms'))->toBe(['driver' => 'eloquent', 'model' => Editor::class])
        ->and(config('auth.defaults.guard'))->toBe('web')
        ->and(auth()->guard('made-cms')->getProvider()->createModel())->toBeInstanceOf(Editor::class);
});

it('keeps a guard and provider the host defined itself', function (): void {
    config([
        'auth.guards.made-cms' => ['driver' => 'session', 'provider' => 'host-editors'],
        'auth.providers.made-cms' => ['driver' => 'database', 'table' => 'host_editors'],
    ]);

    (new CmsPackageServiceProvider(app()))->register();

    expect(config('auth.guards.made-cms.provider'))->toBe('host-editors')
        ->and(config('auth.providers.made-cms.driver'))->toBe('database');
});

it('registers the editor command', function (): void {
    expect(Artisan::all())->toHaveKey('made-cms:editor');
});

it('registers the command that builds the usage of media again', function (): void {
    expect(Artisan::all())->toHaveKey('made-cms:media-usage');
});

it('registers the command that checks the svgs of the media library again', function (): void {
    expect(Artisan::all())->toHaveKey('made-cms:media-svgs');
});

it('registers the command that makes the missing thumbnails', function (): void {
    expect(Artisan::all())->toHaveKey('made-cms:media-thumbnails');
});

it('registers the command that makes the missing narrower sizes of photos', function (): void {
    expect(Artisan::all())->toHaveKey('made-cms:media-variants');
});

it('registers the prune command and runs it every day', function (): void {
    $events = collect(app(Schedule::class)->events())
        ->filter(fn (Event $event): bool => str_contains((string) $event->command, 'made-cms:prune'));

    expect(Artisan::all())->toHaveKey('made-cms:prune')
        ->and($events)->toHaveCount(1)
        ->and($events->first()?->expression)->toBe('0 0 * * *');
});

it('registers the command that publishes the planned pages and runs it every minute', function (): void {
    $events = collect(app(Schedule::class)->events())
        ->filter(fn (Event $event): bool => str_contains((string) $event->command, 'made-cms:publish-scheduled'));

    expect(Artisan::all())->toHaveKey('made-cms:publish-scheduled')
        ->and($events)->toHaveCount(1)
        ->and($events->first()?->expression)->toBe('* * * * *');
});

it('registers the command that notes the version this site runs and runs it every five minutes', function (): void {
    $events = collect(app(Schedule::class)->events())
        ->filter(fn (Event $event): bool => str_contains((string) $event->command, 'made-cms:note-version'));

    expect(Artisan::all())->toHaveKey('made-cms:note-version')
        ->and($events)->toHaveCount(1)
        ->and($events->first()?->expression)->toBe('*/5 * * * *');
});

it('registers the command that mails the submissions that wait and runs it every five minutes, without overlapping for at most ten', function (): void {
    $events = collect(app(Schedule::class)->events())
        ->filter(fn (Event $event): bool => str_contains((string) $event->command, 'made-cms:forms:mail'));

    expect(Artisan::all())->toHaveKey('made-cms:forms:mail')
        ->and($events)->toHaveCount(1)
        ->and($events->first()?->expression)->toBe('*/5 * * * *')
        ->and($events->first()?->withoutOverlapping)->toBeTrue()
        ->and($events->first()?->expiresAt)->toBe(10);
});

/**
 * The scheduled runs of a command of the package, from a scheduler built again with the config of the test.
 *
 * @return list<Event>
 */
function scheduledRuns(string $command): array
{
    app()->forgetInstance(Schedule::class);

    return array_values(array_filter(
        app(Schedule::class)->events(),
        fn (Event $event): bool => str_ends_with((string) $event->command, $command),
    ));
}

it('registers the command that checks the links and runs it every night without overlapping', function (): void {
    $runs = scheduledRuns('made-cms:links:check');

    expect(Artisan::all())->toHaveKey('made-cms:links:check')
        ->and($runs)->toHaveCount(1)
        ->and($runs[0]->expression ?? null)->toBe('10 3 * * *')
        ->and($runs[0]->withoutOverlapping ?? null)->toBeTrue();
});

it('checks the links at the time config says', function (): void {
    config(['made-cms-package.links.check.at' => '04:30']);

    expect(scheduledRuns('made-cms:links:check')[0]->expression ?? null)->toBe('30 4 * * *');
});

it('checks the links at ten past three when config says a time it cannot read', function (mixed $at): void {
    config(['made-cms-package.links.check.at' => $at]);

    expect(scheduledRuns('made-cms:links:check')[0]->expression ?? null)->toBe('10 3 * * *');
})->with([
    'no time' => ['vannacht'],
    'an hour too many' => ['24:00'],
    'nothing' => [null],
]);

it('leaves the nightly check of the links out when config switches it off', function (): void {
    config(['made-cms-package.links.check.enabled' => false]);

    expect(scheduledRuns('made-cms:links:check'))->toBe([])
        ->and(Artisan::all())->toHaveKey('made-cms:links:check');
});

it('registers the command that builds the sitemaps again', function (): void {
    expect(Artisan::all())->toHaveKey('made-cms:sitemap');
});

it('builds the sitemaps again after every change of a page that can change them', function (string $event): void {
    EventFacade::fake();

    EventFacade::assertListening($event, RebuildSitemaps::class);
})->with([
    PagePublished::class,
    PageUpdated::class,
    PageMoved::class,
    PageDeleted::class,
    PageRestored::class,
    PageVisibilityChanged::class,
    PageMetaUpdated::class,
    PageTakenOffline::class,
]);

it('makes sure work deferred until after the answer runs, also with a kernel of the site that lacks it', function (): void {
    expect(app(Kernel::class)->hasMiddleware(InvokeDeferredCallbacks::class))->toBeTrue();

    app()->singleton(Kernel::class, fn (Application $app): Kernel => new class($app, $app->make(Router::class)) extends FoundationKernel
    {
        /**
         * A kernel of its own keeps its own list of global middleware.
         *
         * @param  array<int, class-string|string>  $middleware
         */
        public function setGlobalMiddleware(array $middleware): static
        {
            return $this;
        }
    });

    /** @var FoundationKernel $kernel */
    $kernel = app(Kernel::class);

    expect($kernel->getGlobalMiddleware())->toBe([InvokeDeferredCallbacks::class]);
});

it('keeps deleted pages for thirty days', function (): void {
    expect(config('made-cms-package.pages.keep_deleted_days'))->toBe(30);
});

it('keeps the twenty newest versions of a page', function (): void {
    expect(config('made-cms-package.pages.keep_versions'))->toBe(20);
});

it('keeps the counts of the addresses for ninety days and takes a hundred new dead doors a day', function (): void {
    expect(config('made-cms-package.address_hits'))->toBe([
        'keep_days' => 90,
        'new_paths_per_day' => 100,
        'bots' => [],
        'bot_paths' => [],
    ]);
});

it('appends the launcher middleware to the web middleware group', function (): void {
    /** @var FoundationKernel $kernel */
    $kernel = app(Kernel::class);

    expect($kernel->getMiddlewareGroups()['web'])->toContain(InjectLauncher::class)
        ->and(app('router')->getMiddlewareGroups()['web'])->toContain(InjectLauncher::class);
});

it('registers the launcher asset route without middleware', function (): void {
    $route = Route::getRoutes()->getByName('made-cms-package.launcher.asset');

    expect($route)->not->toBeNull()
        ->and($route?->uri())->toBe('made-cms/launcher/{asset}')
        ->and($route?->gatherMiddleware())->toBe([]);
});

it('loads the Dutch translations by default', function (): void {
    expect(__('made-cms-package::pages.status.draft'))->toBe('Concept')
        ->and(__('made-cms-package::pages.status.published'))->toBe('Live')
        ->and(__('made-cms-package::launcher.title'))->toBe('Beheer deze site');
});

it('loads the English translations', function (): void {
    app()->setLocale('en');

    expect(__('made-cms-package::pages.status.draft'))->toBe('Draft')
        ->and(__('made-cms-package::launcher.title'))->toBe('Manage this site');
});

it('ships every translation in Dutch and English', function (string $file): void {
    $dutch = require __DIR__."/../../lang/nl/{$file}.php";
    $english = require __DIR__."/../../lang/en/{$file}.php";

    expect(array_keys(Arr::dot($english)))->toBe(array_keys(Arr::dot($dutch)));
})->with(['pages', 'launcher', 'console', 'mail', 'strips', 'scan', 'media', 'cms', 'sitemap', 'meta', 'redirects', 'releases', 'whats_new', 'news', 'forms']);

it('registers the view namespace', function (): void {
    expect(app('view')->getFinder()->getHints())->toHaveKey('made-cms-package');
});

it('registers the made-cms blade component namespace', function (): void {
    expect(app(BladeCompiler::class)->getClassComponentNamespaces())
        ->toHaveKey('made-cms', 'Made\\CmsPackage\\Http\\Components');
});

it('registers the publish tags promised in the README', function (string $tag): void {
    expect(ServiceProvider::pathsToPublish(CmsPackageServiceProvider::class, $tag))->not->toBeEmpty();
})->with([
    'made-cms-package',
    'made-cms-package-config',
    'made-cms-package-migrations',
    'made-cms-package-views',
    'made-cms-package-lang',
    'made-cms-package-assets',
]);

it('ships the migrations for every context', function (string $table): void {
    expect(Schema::hasTable($table))->toBeTrue();
})->with(['cms_editors', 'cms_login_codes', 'cms_pages', 'cms_routes', 'cms_media_folders', 'cms_media', 'cms_media_usages', 'cms_sitemaps', 'cms_page_versions', 'cms_address_hits', 'cms_not_found_paths', 'cms_robots_rules', 'cms_links', 'cms_link_usages', 'cms_redirects', 'cms_site_versions', 'cms_menu_items', 'cms_tags', 'cms_page_tags']);

it('maps the models with an address to a morph alias without forcing a map on the host', function (): void {
    expect(Relation::getMorphedModel('cms_page'))->toBe(Page::class)
        ->and((new Page)->getMorphClass())->toBe('cms_page')
        ->and(Relation::getMorphedModel('cms_redirect'))->toBe(Redirect::class)
        ->and((new Redirect)->getMorphClass())->toBe('cms_redirect')
        ->and(Relation::requiresMorphMap())->toBeFalse();
});

it('registers the madeCms route macro', function (): void {
    expect(Route::hasMacro('madeCms'))->toBeTrue();
});

it('has the route macro ready before any provider boots, so the routes of a site can use it', function (): void {
    Router::flushMacros();

    (new CmsPackageServiceProvider(app()))->register();

    expect(Router::hasMacro('madeCms'))->toBeTrue();
});
