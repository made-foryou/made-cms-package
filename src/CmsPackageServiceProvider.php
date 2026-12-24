<?php

declare(strict_types=1);

namespace Made\CmsPackage;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Foundation\Http\Kernel;
use Illuminate\Foundation\Http\Middleware\InvokeDeferredCallbacks;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\Compilers\BladeCompiler;
use Made\CmsPackage\Access\Actions\RecogniseDevice;
use Made\CmsPackage\Access\Data\LoginStart;
use Made\CmsPackage\Access\Events\ConfirmationCodeIssued;
use Made\CmsPackage\Access\Events\EditorEmailChanged;
use Made\CmsPackage\Access\Events\EditorEmailChangeUndone;
use Made\CmsPackage\Access\Events\EmailChangeRequested;
use Made\CmsPackage\Access\Events\LoginCodeIssued;
use Made\CmsPackage\Access\Events\PasskeyAdded;
use Made\CmsPackage\Access\Events\PasskeyRemoved;
use Made\CmsPackage\Access\Events\PasswordChanged;
use Made\CmsPackage\Access\Events\PasswordRemoved;
use Made\CmsPackage\Access\Events\RecoveryCodesRegenerated;
use Made\CmsPackage\Access\Events\RecoveryCodeUsed;
use Made\CmsPackage\Access\Events\SiteVersionNoted;
use Made\CmsPackage\Access\Events\TwoFactorDisabled;
use Made\CmsPackage\Access\Events\TwoFactorEnabled;
use Made\CmsPackage\Access\Listeners\MailAccountChange;
use Made\CmsPackage\Access\Listeners\MailEmailChanged;
use Made\CmsPackage\Access\Listeners\MailSiteUpdate;
use Made\CmsPackage\Access\Listeners\SendConfirmationCode;
use Made\CmsPackage\Access\Listeners\SendEmailChangeCode;
use Made\CmsPackage\Access\Listeners\SendLoginCode;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Console\Commands\CheckLinksCommand;
use Made\CmsPackage\Console\Commands\ConvertToArticleCommand;
use Made\CmsPackage\Console\Commands\CreateEditorCommand;
use Made\CmsPackage\Console\Commands\FormsCommand;
use Made\CmsPackage\Console\Commands\LinksCommand;
use Made\CmsPackage\Console\Commands\MailFormSubmissionsCommand;
use Made\CmsPackage\Console\Commands\MediaSvgsCommand;
use Made\CmsPackage\Console\Commands\MediaThumbnailsCommand;
use Made\CmsPackage\Console\Commands\MediaUsageCommand;
use Made\CmsPackage\Console\Commands\MediaVariantsCommand;
use Made\CmsPackage\Console\Commands\NoteVersionCommand;
use Made\CmsPackage\Console\Commands\PrunePagesCommand;
use Made\CmsPackage\Console\Commands\PublishScheduledPagesCommand;
use Made\CmsPackage\Console\Commands\SitemapCommand;
use Made\CmsPackage\Content\Actions\CheckLinks;
use Made\CmsPackage\Content\Attention\ArticlePhotoSource;
use Made\CmsPackage\Content\Attention\ArticleSummarySource;
use Made\CmsPackage\Content\Attention\BrokenLinkSource;
use Made\CmsPackage\Content\Attention\EmptyPageSource;
use Made\CmsPackage\Content\Attention\ImageWithoutAltSource;
use Made\CmsPackage\Content\Attention\ManyH1Source;
use Made\CmsPackage\Content\Attention\MetaDescriptionLengthSource;
use Made\CmsPackage\Content\Attention\MetaDescriptionSource;
use Made\CmsPackage\Content\Attention\MetaTitleSharedSource;
use Made\CmsPackage\Content\Attention\MetaTitleSource;
use Made\CmsPackage\Content\Attention\PublicationFailedSource;
use Made\CmsPackage\Content\Attention\PublicationOverdueSource;
use Made\CmsPackage\Content\Attention\StaleDraftSource;
use Made\CmsPackage\Content\Collections\Collections;
use Made\CmsPackage\Content\Data\AltTextSources;
use Made\CmsPackage\Content\Data\AttentionSources;
use Made\CmsPackage\Content\Data\DescriptionSources;
use Made\CmsPackage\Content\Data\EditMode;
use Made\CmsPackage\Content\Data\RedirectTargetSources;
use Made\CmsPackage\Content\Data\ServedAddress;
use Made\CmsPackage\Content\Data\SitemapSources;
use Made\CmsPackage\Content\Data\SitePrefixes;
use Made\CmsPackage\Content\Events\PageConvertedToArticle;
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
use Made\CmsPackage\Content\Sitemap\PageSitemapSource;
use Made\CmsPackage\Content\Strips\StripTypes;
use Made\CmsPackage\Content\Suggestions\AboveRedirectTargetSource;
use Made\CmsPackage\Content\Suggestions\BotPathRedirectTargetSource;
use Made\CmsPackage\Content\Suggestions\FileNameAltTextSource;
use Made\CmsPackage\Content\Suggestions\FormerAddressRedirectTargetSource;
use Made\CmsPackage\Content\Suggestions\NameRedirectTargetSource;
use Made\CmsPackage\Content\Suggestions\PageTextDescriptionSource;
use Made\CmsPackage\Forms\Events\FormSubmitted;
use Made\CmsPackage\Forms\Listeners\MailFormSubmission;
use Made\CmsPackage\Http\Cookies\EditorDevice;
use Made\CmsPackage\Http\Middleware\EndOutdatedSession;
use Made\CmsPackage\Http\Middleware\InjectLauncher;
use Made\CmsPackage\Http\Responses\AccountRedirect;
use Made\CmsPackage\Http\Responses\FormReplyResponse;
use Made\CmsPackage\Http\Responses\ThrottledResponse;
use Made\CmsPackage\Http\Routing\RouterMixin;
use Made\CmsPackage\Http\Routing\SiteRoutes;
use Made\CmsPackage\Http\Session\LoginSession;
use Made\CmsPackage\Http\Site\FormPost;
use Made\CmsPackage\Support\InstalledPackage;
use Made\CmsPackage\Support\PublishedMigrations;
use Made\CmsPackage\Support\ReleaseNotes;
use Made\CmsPackage\Support\VisitorNetwork;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CmsPackageServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/made-cms-package.php', 'made-cms-package');

        $this->registerGuard();

        $this->registerStripTypes();
        $this->registerPageTypes();
        $this->registerCollections();
        $this->registerMenus();
        $this->registerReleases();

        $this->registerPageRequestState();

        $this->registerSitemap();
        $this->registerAttention();
        $this->registerSuggestions();

        // Route::madeCms(): the site serves the CMS pages with one line in its own routes. Registered here and not in
        // boot(), because the routes of a site may load as soon as its route provider boots, before this provider does.
        Router::mixin(new RouterMixin);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes/made-cms-package.php');

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'made-cms-package');

        // The launcher markup belongs to its package-served script and styles, so it is never published.
        $this->loadViewsFrom(__DIR__.'/../resources/launcher', 'made-cms-package-launcher');

        // <x-made-cms::strips>: the Blade components a site renders its CMS pages with.
        $this->callAfterResolving(BladeCompiler::class, function (BladeCompiler $blade): void {
            $blade->componentNamespace('Made\\CmsPackage\\Http\\Components', 'made-cms');
        });

        $this->loadTranslationsFrom(__DIR__.'/../lang', 'made-cms-package');

        // Synchronous on purpose: the event carries the plain code, which must never end up in a queue payload.
        Event::listen(LoginCodeIssued::class, SendLoginCode::class);
        Event::listen(ConfirmationCodeIssued::class, SendConfirmationCode::class);
        Event::listen(EmailChangeRequested::class, SendEmailChangeCode::class);
        Event::listen(EditorEmailChanged::class, MailEmailChanged::class);

        // Every change of how an editor logs in is told by mail, once the answer is sent.
        Event::listen(PasswordChanged::class, MailAccountChange::class);
        Event::listen(PasswordRemoved::class, MailAccountChange::class);
        Event::listen(TwoFactorEnabled::class, MailAccountChange::class);
        Event::listen(TwoFactorDisabled::class, MailAccountChange::class);
        Event::listen(RecoveryCodesRegenerated::class, MailAccountChange::class);
        Event::listen(RecoveryCodeUsed::class, MailAccountChange::class);
        Event::listen(EditorEmailChangeUndone::class, MailAccountChange::class);
        Event::listen(PasskeyAdded::class, MailAccountChange::class);
        Event::listen(PasskeyRemoved::class, MailAccountChange::class);

        // A version the site never ran: its owners hear about it by mail, once the answer is sent.
        Event::listen(SiteVersionNoted::class, MailSiteUpdate::class);

        // What a visitor sends goes out by mail once the answer is sent; synchronous, so no answer is in a queue payload.
        Event::listen(FormSubmitted::class, MailFormSubmission::class);

        // Every change of a page that can change the sitemap builds it again, once the answer is sent.
        Event::listen([
            PagePublished::class,
            PageUpdated::class,
            PageMoved::class,
            PageDeleted::class,
            PageRestored::class,
            PageVisibilityChanged::class,
            PageMetaUpdated::class,
            PageTakenOffline::class,
            PageConvertedToArticle::class,
        ], RebuildSitemaps::class);

        $this->registerRateLimiters();

        // A form of a visitor whose page stood open longer than the session goes back to that page with what was
        // typed, instead of the error page of the site. Laravel wraps the mismatch before it asks for an answer.
        $this->callAfterResolving(ExceptionHandler::class, function (mixed $handler): void {
            if ($handler instanceof Handler) {
                $handler->renderable(static fn (HttpException $exception, Request $request): ?Response => $exception->getPrevious() instanceof TokenMismatchException && $request->routeIs('made-cms-package.forms.submit')
                    ? FormReplyResponse::expired($request)
                    : null);
            }
        });

        // A short alias instead of the class name in cms_routes, so moving the model never breaks an address.
        // Added to the host's map; requiring a map for every model is the host's call.
        Relation::morphMap(['cms_page' => Page::class, 'cms_redirect' => Redirect::class]);

        // Unconditional, because the kernel only resolves for HTTP requests. Appending to the kernel group
        // (instead of the router) survives every later sync of the middleware groups to the router.
        $this->callAfterResolving(HttpKernel::class, function (mixed $kernel): void {
            if ($kernel instanceof Kernel && array_key_exists('web', $kernel->getMiddlewareGroups())) {
                $kernel->appendMiddlewareToGroup('web', InjectLauncher::class);
                // Inside the launcher, so a page after logging out an outdated session shows the launcher of a guest.
                $kernel->appendMiddlewareToGroup('web', EndOutdatedSession::class);
            }

            // The sitemap is built after the answer (defer()). A kernel of its own, or global middleware the site
            // replaced, may lack the middleware that runs deferred work; without it the sitemap would never follow.
            if ($kernel instanceof Kernel && ! $kernel->hasMiddleware(InvokeDeferredCallbacks::class)) {
                $kernel->prependMiddleware(InvokeDeferredCallbacks::class);
            }
        });

        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->commands([
            CreateEditorCommand::class,
            PrunePagesCommand::class,
            PublishScheduledPagesCommand::class,
            NoteVersionCommand::class,
            SitemapCommand::class,
            MediaUsageCommand::class,
            MediaSvgsCommand::class,
            MediaThumbnailsCommand::class,
            MediaVariantsCommand::class,
            LinksCommand::class,
            CheckLinksCommand::class,
            ConvertToArticleCommand::class,
            MailFormSubmissionsCommand::class,
            FormsCommand::class,
        ]);

        // With the host's scheduler: deleted pages can be restored for a while and go for good after that, and a
        // planned publication goes live within the minute of its moment. Publishing every minute needs no lock against
        // overlapping runs: a page is published with its row locked and only while it is still planned at that moment.
        // A deploy is noticed within five minutes, also when nobody opens the CMS; the database notes a version once,
        // so the owners hear about it once, whatever the number of servers that run the scheduler.
        // A submission whose mail failed is tried again every five minutes, never twice at once, as its attempt comes;
        // a round that died leaves its lock for ten minutes only, not the day the scheduler would hold it.
        // The links are checked every night, never twice at once: a round waits on the sites it asks.
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command('made-cms:prune')->daily();
            $schedule->command('made-cms:publish-scheduled')->everyMinute();
            $schedule->command('made-cms:note-version')->everyFiveMinutes();
            $schedule->command('made-cms:forms:mail')->everyFiveMinutes()->withoutOverlapping(10);

            if (config('made-cms-package.links.check.enabled', true) !== false) {
                $schedule->command('made-cms:links:check')->dailyAt(CheckLinks::at())->withoutOverlapping();
            }
        });

        $this->publishes([
            __DIR__.'/../config/made-cms-package.php' => config_path('made-cms-package.php'),
        ], ['made-cms-package', 'made-cms-package-config']);

        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/made-cms-package'),
        ], ['made-cms-package', 'made-cms-package-views']);

        $this->publishes([
            __DIR__.'/../lang' => $this->app->langPath('vendor/made-cms-package'),
        ], ['made-cms-package', 'made-cms-package-lang']);

        $this->publishes([
            __DIR__.'/../public' => public_path('vendor/made-cms-package'),
        ], ['made-cms-package', 'made-cms-package-assets']);

        // Each migration on its own: one the host published already is skipped, never published again under a new
        // date (PublishedMigrations). Only a command reads the folder of the host.
        if ($this->app->runningInConsole()) {
            $this->publishes(
                PublishedMigrations::paths(__DIR__.'/../database/migrations', database_path('migrations'), now()),
                ['made-cms-package', 'made-cms-package-migrations'],
            );
        }
    }

    /**
     * Editors log in through a session guard of their own, so the CMS never touches the users or guards of the host.
     * A host that defines the guard or provider itself keeps its own definition.
     */
    private function registerGuard(): void
    {
        $config = $this->app->make('config');
        $guard = $config->string('made-cms-package.auth.guard');

        if (! $config->has("auth.providers.{$guard}")) {
            $config->set("auth.providers.{$guard}", ['driver' => 'eloquent', 'model' => Editor::class]);
        }

        if (! $config->has("auth.guards.{$guard}")) {
            $config->set("auth.guards.{$guard}", ['driver' => 'session', 'provider' => $guard]);
        }
    }

    /**
     * Off for every request, until the page route switches it on for an editor, and no page served yet, until the page
     * route serves one. Scoped, so a long-running worker (Octane, queue) forgets them with the other per-request instances.
     */
    private function registerPageRequestState(): void
    {
        $this->app->scoped(EditMode::class, static fn (): EditMode => EditMode::off());
        $this->app->scoped(ServedAddress::class, static fn (): ServedAddress => ServedAddress::none());
    }

    /**
     * What the sitemap lists, in this order: the pages (collections and images add a source of their own later), and
     * the route groups that serve them, one sitemap each.
     */
    private function registerSitemap(): void
    {
        $this->app->bind(SitemapSources::class, static fn (): SitemapSources => new SitemapSources([new PageSitemapSource]));

        // Read from the routes each time it is needed, never at boot: the routes of the site load after this provider.
        $this->app->bind(SitePrefixes::class, static fn (Application $app): SitePrefixes => SiteRoutes::prefixes($app->make(Router::class)));
    }

    /**
     * Where the attention points of a page come from, in this order.
     */
    private function registerAttention(): void
    {
        $this->app->bind(AttentionSources::class, static fn (): AttentionSources => new AttentionSources([
            new PublicationFailedSource,
            new PublicationOverdueSource,
            new StaleDraftSource,
            new MetaDescriptionSource,
            new MetaTitleSource,
            new MetaDescriptionLengthSource,
            new MetaTitleSharedSource,
            new ImageWithoutAltSource,
            new ManyH1Source,
            new BrokenLinkSource,
            new EmptyPageSource,
            new ArticlePhotoSource,
            new ArticleSummarySource,
        ]));
    }

    /**
     * Where a proposed description in Google (SuggestPageDescription), a proposed alt text (SuggestAltText) and a
     * proposed destination of a dead door (SuggestRedirectTarget) come from: the text of the page, the name of the file
     * and the history and names of the site now, an AI later (#98). The order is the order they are asked in.
     */
    private function registerSuggestions(): void
    {
        $this->app->bind(DescriptionSources::class, static fn (): DescriptionSources => new DescriptionSources([
            new PageTextDescriptionSource,
        ]));

        $this->app->bind(AltTextSources::class, static fn (): AltTextSources => new AltTextSources([
            new FileNameAltTextSource,
        ]));

        $this->app->bind(RedirectTargetSources::class, static fn (): RedirectTargetSources => new RedirectTargetSources([
            new FormerAddressRedirectTargetSource,
            new BotPathRedirectTargetSource,
            new NameRedirectTargetSource,
            new AboveRedirectTargetSource,
        ]));
    }

    /**
     * The catalogue of the site's strip types. It scans the folder only once, the first time it is needed.
     */
    private function registerStripTypes(): void
    {
        $this->app->singleton(StripTypes::class, function (): StripTypes {
            $config = $this->app->make('config');

            return StripTypes::discover(
                $config->string('made-cms-package.strips.path'),
                $config->string('made-cms-package.strips.namespace'),
                array_values(array_filter((array) $config->get('made-cms-package.strips.categories', []), is_string(...))),
            );
        });
    }

    /**
     * The catalogue of the site's page types, checked against its strip types. It scans the folder only once, the
     * first time it is needed.
     */
    private function registerPageTypes(): void
    {
        $this->app->singleton(PageTypes::class, function (): PageTypes {
            $config = $this->app->make('config');

            return PageTypes::discover(
                $config->string('made-cms-package.page_types.path'),
                $config->string('made-cms-package.page_types.namespace'),
                $this->app->make(StripTypes::class),
            );
        });
    }

    /**
     * The catalogue of the site's collections, checked against its page types and strip types. It scans the folder
     * only once, the first time it is needed.
     */
    private function registerCollections(): void
    {
        $this->app->singleton(Collections::class, function (): Collections {
            $config = $this->app->make('config');

            return Collections::discover(
                $config->string('made-cms-package.collections.path'),
                $config->string('made-cms-package.collections.namespace'),
                $this->app->make(PageTypes::class),
                $this->app->make(StripTypes::class),
            );
        });
    }

    /**
     * The menus of the site next to the main menu, checked once, the first time they are needed.
     */
    private function registerMenus(): void
    {
        $this->app->singleton(Menus::class, fn (): Menus => Menus::fromConfig(
            (array) $this->app->make('config')->get('made-cms-package.menus', []),
        ));
    }

    /**
     * The version Composer installed and the notes for editors per version: read once, so a test puts others in
     * their place.
     */
    private function registerReleases(): void
    {
        $this->app->singleton(InstalledPackage::class, fn (): InstalledPackage => InstalledPackage::fromComposer());
        $this->app->singleton(ReleaseNotes::class, fn (): ReleaseNotes => new ReleaseNotes);
    }

    /**
     * Every limit is keyed on what was typed (hashed) and the network, never on whether an account exists,
     * so a limit answers the same for known and unknown addresses. Needs a persistent cache store.
     */
    private function registerRateLimiters(): void
    {
        $throttled = fn (Request $request, array $headers): mixed => ThrottledResponse::make($headers);
        $email = fn (Request $request): string => hash('sha256', (string) LoginSession::of($request)->email());
        $network = static fn (Request $request): string => VisitorNetwork::of($request->ip());

        // Per typed address, whatever the network, so rotating ip addresses gets no further. A browser that logged in
        // with the address before counts on its own, so whoever exhausts the limit never locks the editor out there.
        $address = fn (Request $request, Limit $limit, string $name): array => ($key = $this->address($request)) === null
            ? []
            : [$limit->by($name.'|'.$key)->response($throttled)];

        RateLimiter::for('made-cms-package.login-code', fn (Request $request): array => [
            Limit::perMinutes(10, 3)->by('login-code|'.$email($request).'|'.$network($request))->response($throttled),
            Limit::perHour(20)->by('login-code-ip|'.$network($request))->response($throttled),
            ...$address($request, Limit::perHour(10), 'login-code-address'),
        ]);

        // Checking a code or a link: every code allows login_code.max_attempts tries, and asking for codes is limited.
        RateLimiter::for('made-cms-package.login', fn (Request $request): array => [
            Limit::perMinute(10)->by('login|'.$email($request).'|'.$network($request))->response($throttled),
            Limit::perMinute(30)->by('login-ip|'.$network($request))->response($throttled),
        ]);

        RateLimiter::for('made-cms-package.password', fn (Request $request): array => [
            Limit::perMinute(10)->by('password|'.$email($request).'|'.$network($request))->response($throttled),
            Limit::perMinute(30)->by('password-ip|'.$network($request))->response($throttled),
            ...$address($request, Limit::perHour(50), 'password-address'),
        ]);

        RateLimiter::for('made-cms-package.passkey', fn (Request $request): array => [
            Limit::perMinute(10)->by('passkey|'.$email($request).'|'.$network($request))->response($throttled),
            Limit::perMinute(30)->by('passkey-ip|'.$network($request))->response($throttled),
            ...$address($request, Limit::perHour(50), 'passkey-address'),
        ]);

        // Per editor: the one halfway through a password login. Reaching this step takes the right password, so a limit
        // per editor, whatever the network, tells nothing about an account. Every request counts, but a right code ends
        // the step: in practice it counts the wrong codes.
        RateLimiter::for('made-cms-package.two-factor', function (Request $request) use ($throttled, $network): array {
            $editor = $this->twoFactorEditor($request);

            return $editor === null
                ? [Limit::perMinute(5)->by('two-factor|guest|'.$network($request))->response($throttled)]
                : [
                    Limit::perMinute(5)->by('two-factor|'.$editor.'|'.$network($request))->response($throttled),
                    Limit::perHour(10)->by('two-factor-editor|'.$editor)->response($throttled),
                ];
        });

        // Confirming it is the editor and setting the password, in the windows of Je account: per editor, network and
        // form, and per editor whatever the network. Too often goes back to the window, with the wait under its field.
        $window = fn (Request $request, array $headers): mixed => AccountRedirect::throttled($request, $headers);

        RateLimiter::for('made-cms-package.confirm', fn (Request $request): array => [
            Limit::perMinute(5)->by('confirm|'.$this->accountEditor($request).'|'.$network($request).'|'.$request->route()?->getName())->response($window),
            Limit::perHour(20)->by('confirm-editor|'.$this->accountEditor($request))->response($window),
        ]);

        RateLimiter::for('made-cms-package.confirm-code', fn (Request $request): array => [
            Limit::perMinutes(10, 3)->by('confirm-code|'.$this->accountEditor($request))->response($window),
            Limit::perHour(20)->by('confirm-code-ip|'.$network($request))->response($window),
        ]);

        // Adding a passkey, in the window of Je account: as confirming, but its script gets the wait in JSON.
        RateLimiter::for('made-cms-package.passkey-registration', fn (Request $request): array => [
            Limit::perMinute(10)->by('passkey-registration|'.$this->accountEditor($request).'|'.$network($request))->response($throttled),
            Limit::perHour(30)->by('passkey-registration-editor|'.$this->accountEditor($request))->response($throttled),
        ]);

        // A form on the site, per form and network: enough for an office behind one address, not for a script. The
        // visitor reads how long to wait and keeps what was typed.
        RateLimiter::for('made-cms-package.form', function (Request $request): array {
            $sender = hash('sha256', FormPost::key($request)).'|'.VisitorNetwork::of($request->ip());

            return [
                Limit::perMinute(10)->by('form|'.$sender)->response(FormReplyResponse::throttled(...)),
                Limit::perHour(60)->by('form-hour|'.$sender)->response(FormReplyResponse::throttled(...)),
            ];
        });

        // A code on a new address: per editor, per network, and per typed address whoever asks, so nobody fills a mailbox
        // with codes it never asked for.
        RateLimiter::for('made-cms-package.email-change', fn (Request $request): array => [
            Limit::perMinutes(10, 3)->by('email-change|'.$this->accountEditor($request))->response($window),
            Limit::perHour(20)->by('email-change-ip|'.$network($request))->response($window),
            Limit::perHour(5)->by('email-change-address|'.hash('sha256', mb_strtolower(trim(is_string($typed = $request->input('email')) ? $typed : ''))))->response($window),
        ]);
    }

    /**
     * The logged-in editor, for the limits of Je account; a guest never gets past EnsureEditor.
     */
    private function accountEditor(Request $request): string
    {
        $editor = $request->user(config()->string('made-cms-package.auth.guard'))?->getAuthIdentifier();

        return is_scalar($editor) ? (string) $editor : 'guest';
    }

    /**
     * The editor who enters a second factor: the one halfway through a password login.
     */
    private function twoFactorEditor(Request $request): ?string
    {
        $editor = LoginSession::of($request)->pendingTwoFactor()['editor'] ?? null;

        return is_scalar($editor) ? (string) $editor : null;
    }

    /**
     * The typed address (hashed) of the login in this browser, marked when the browser logged in with it before;
     * null when no address was typed yet.
     */
    private function address(Request $request): ?string
    {
        $email = LoginSession::of($request)->email();

        if ($email === null) {
            return null;
        }

        $known = RecogniseDevice::run(new LoginStart($email, EditorDevice::read($request)));

        return hash('sha256', $email).($known ? '|device' : '');
    }
}
