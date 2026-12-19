<?php

declare(strict_types=1);

use Dom\Element;
use Dom\HTMLDocument;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Illuminate\View\View;
use Made\CmsPackage\Access\Actions\RememberDevice;
use Made\CmsPackage\Access\Enums\LoginMethod;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Enums\Theme;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Cookies\EditorDevice;
use Made\CmsPackage\Http\Cookies\ThemeCookie;
use Made\CmsPackage\Http\Middleware\InjectLauncher;

function launcherTestPage(): string
{
    return '<!DOCTYPE html><html><head><title>Site</title></head><body><main>Welkom</main></body></html>';
}

beforeEach(function (): void {
    config(['made-cms-package.launcher.allowed_ips' => ['203.0.113.0/24']]);

    Route::middleware('web')->group(function (): void {
        Route::get('/', fn (): string => launcherTestPage());
        Route::post('/', fn (): string => launcherTestPage());
        Route::get('json', fn (): array => ['body' => '</body>']);
        Route::get('redirect', fn () => redirect('/'));
        Route::get('missing', fn () => response(launcherTestPage(), 404));
        Route::get('fragment', fn (): string => '<p>Geen body</p>');
        Route::get('text', fn () => response('</body>', 200, ['Content-Type' => 'text/plain']));
        Route::get('download', fn () => response(launcherTestPage(), 200, ['Content-Disposition' => 'attachment; filename="page.html"']));
        Route::get('nested', fn (): string => '<html><body><template><body></body></template><p>Tekst</p></BODY></html>');
        Route::get('nova/resources', fn (): string => launcherTestPage());
        Route::get('view', fn () => view('made-cms-package-test::page'));
        Route::get('cached', fn () => response(launcherTestPage())->setPublic()->setSharedMaxAge(600)->setEtag('abc'));
        Route::get('sized', fn () => response(launcherTestPage(), 200, ['Content-Length' => (string) strlen(launcherTestPage())]));
        Route::get('gzipped', fn () => response(launcherTestPage(), 200, ['Content-Encoding' => 'gzip']));
        Route::get('streamed', fn () => response()->stream(function (): void {}, 200, ['Content-Type' => 'text/html']));
        Route::get('file', fn () => response()->file(__DIR__.'/../../../Fixtures/views/page.blade.php', ['Content-Type' => 'text/html']));
        Route::get('made-cms/page', fn (): string => launcherTestPage())->name('made-cms-package.test-page');
        Route::get('titled', fn (): string => '<html><head><title>Over ons | TTV Merwestad</title></head><body></body></html>');
        Route::get('named', fn (): string => '<html><head><title>Iets anders</title><meta name="made-cms:page" content="Trainingstijden"></head><body></body></html>');
        Route::get('over-ons', fn (): string => '<html><head></head><body></body></html>');
    });

    app('view')->addNamespace('made-cms-package-test', __DIR__.'/../../../Fixtures/views');
});

function visitLauncherPageFrom(string $ip): TestResponse
{
    return test()->withServerVariables(['REMOTE_ADDR' => $ip])->get('/');
}

it('injects the launcher for a visitor from an allowed ip address', function (): void {
    $response = visitLauncherPageFrom('203.0.113.5');

    $response->assertOk()
        ->assertSee('<made-cms-launcher', false)
        ->assertSee('<main>Welkom</main>', false);

    expect(substr_count((string) $response->getContent(), '<made-cms-launcher'))->toBe(1)
        ->and((string) $response->getContent())->toEndWith('</body></html>');
});

it('injects the launcher for a remembered editor from any ip address', function (): void {
    $this->withCookie(InjectLauncher::COOKIE, '1')
        ->withServerVariables(['REMOTE_ADDR' => '198.51.100.20'])
        ->get('/')
        ->assertSee('<made-cms-launcher', false);
});

it('does not trust a cookie that was not encrypted by the application', function (): void {
    $this->withUnencryptedCookie(InjectLauncher::COOKIE, '1')
        ->withServerVariables(['REMOTE_ADDR' => '198.51.100.20'])
        ->get('/')
        ->assertDontSee('<made-cms-launcher', false);
});

it('does not inject the launcher for an unknown visitor', function (): void {
    visitLauncherPageFrom('198.51.100.20')->assertOk()->assertDontSee('<made-cms-launcher', false);
});

it('does not inject the launcher when it is disabled', function (): void {
    config(['made-cms-package.launcher.enabled' => false]);

    visitLauncherPageFrom('203.0.113.5')->assertDontSee('<made-cms-launcher', false);
});

it('only injects into successful full html page responses', function (string $method, string $uri, array $headers = []): void {
    $response = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.5'])
        ->call($method, $uri, server: collect($headers)->mapWithKeys(
            fn (string $value, string $name): array => ['HTTP_'.strtoupper(str_replace('-', '_', $name)) => $value],
        )->all());

    expect((string) $response->getContent())->not->toContain('<made-cms-launcher');
})->with([
    'post request' => ['POST', '/'],
    'inertia visit' => ['GET', '/', ['X-Inertia' => 'true']],
    'ajax request' => ['GET', '/', ['X-Requested-With' => 'XMLHttpRequest']],
    'json response' => ['GET', 'json'],
    'redirect' => ['GET', 'redirect'],
    'error page' => ['GET', 'missing'],
    'html without a body' => ['GET', 'fragment'],
    'plain text' => ['GET', 'text'],
    'download' => ['GET', 'download'],
    'excluded path' => ['GET', 'nova/resources'],
    'cms route' => ['GET', 'made-cms/page'],
    'encoded body' => ['GET', 'gzipped'],
    'streamed response' => ['GET', 'streamed'],
    'file response' => ['GET', 'file'],
]);

it('updates the content length after the injection', function (): void {
    $response = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.5'])->get('sized');

    $response->assertSee('<made-cms-launcher', false);

    expect($response->headers->get('Content-Length'))->toBe((string) strlen((string) $response->getContent()));
});

it('injects before the last closing body tag', function (): void {
    $content = (string) $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.5'])->get('nested')->getContent();

    expect($content)->toStartWith('<html><body><template><body></body></template><p>Tekst</p><made-cms-launcher')
        ->toEndWith('</BODY></html>');
});

it('keeps the original view for assertions in host tests', function (): void {
    $response = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.5'])->get('view');

    $response->assertSee('<made-cms-launcher', false)
        ->assertViewIs('made-cms-package-test::page');

    expect($response->original)->toBeInstanceOf(View::class);
});

it('keeps the injected page out of shared caches', function (): void {
    $response = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.5'])->get('cached');

    $response->assertSee('<made-cms-launcher', false);

    expect($response->headers->getCacheControlDirective('private'))->toBeTrue()
        ->and($response->headers->getCacheControlDirective('no-store'))->toBeTrue()
        ->and($response->headers->hasCacheControlDirective('public'))->toBeFalse()
        ->and($response->headers->hasCacheControlDirective('s-maxage'))->toBeFalse()
        ->and($response->headers->has('ETag'))->toBeFalse();
});

it('leaves pages without the launcher untouched', function (): void {
    $response = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.20'])->get('cached');

    expect($response->headers->hasCacheControlDirective('public'))->toBeTrue()
        ->and($response->headers->get('ETag'))->toBe('"abc"');
});

it('renders the launcher texts in the configured locale', function (): void {
    visitLauncherPageFrom('203.0.113.5')->assertSee('Beheer deze site');

    config(['made-cms-package.launcher.locale' => 'en']);

    visitLauncherPageFrom('203.0.113.5')->assertSee('Manage this site');
});

it('falls back to English for a locale the package does not ship', function (): void {
    config(['made-cms-package.launcher.locale' => 'de', 'app.fallback_locale' => 'de']);

    visitLauncherPageFrom('203.0.113.5')
        ->assertSee('lang="en"', false)
        ->assertSee('Manage this site')
        ->assertDontSee('made-cms-package::launcher');
});

it('names the site host from the application url', function (): void {
    config(['app.url' => 'https://www.ttvmerwestad.nl']);

    visitLauncherPageFrom('203.0.113.5')->assertSee('ttvmerwestad.nl')->assertDontSee('www.ttvmerwestad.nl');
});

it('shows the application name in the panel header', function (): void {
    config(['app.name' => 'TTV Merwestad', 'app.url' => 'https://ttvmerwestad.nl']);

    visitLauncherPageFrom('203.0.113.5')->assertSee('<span class="sitelabel">TTV Merwestad</span>', false);
});

it('names the application in the introduction of the panel', function (): void {
    config(['app.name' => 'TTV Merwestad', 'app.url' => 'https://ttvmerwestad.nl']);

    visitLauncherPageFrom('203.0.113.5')
        ->assertSee('Je gaat TTV Merwestad beheren.')
        ->assertDontSee('Je gaat ttvmerwestad.nl beheren.');
});

it('falls back to the site host when the application has no name of its own', function (?string $name): void {
    config(['app.name' => $name, 'app.url' => 'https://ttvmerwestad.nl']);

    visitLauncherPageFrom('203.0.113.5')->assertSee('<span class="sitelabel">ttvmerwestad.nl</span>', false);
})->with([
    'laravel default' => 'Laravel',
    'empty' => '',
    'missing' => null,
]);

it('links the launcher assets relative to the current host', function (): void {
    visitLauncherPageFrom('203.0.113.5')
        ->assertSee('href="/made-cms/launcher/launcher.css?v=', false)
        ->assertSee('src="/made-cms/launcher/launcher.js?v=', false);
});

it('adds the csp nonce to the launcher stylesheet and script', function (): void {
    Vite::useCspNonce('made-test-nonce');

    $content = (string) visitLauncherPageFrom('203.0.113.5')->getContent();

    expect($content)->toMatch('/<link rel="stylesheet" href="[^"]+" nonce="made-test-nonce">/')
        ->toMatch('/<script type="module" src="[^"]+" nonce="made-test-nonce"><\/script>/');
});

it('never breaks the host page when the launcher fails', function (): void {
    config(['made-cms-package.launcher.allowed_ips' => 'not-a-list']);

    visitLauncherPageFrom('203.0.113.5')->assertOk()->assertSee('<main>Welkom</main>', false)->assertDontSee('<made-cms-launcher', false);
});

it('shows the edit bar instead of the tile to a logged-in editor from any ip address', function (): void {
    $editor = Editor::factory()->create(['name' => 'Menno Tempelaar']);

    $this->actingAs($editor, 'made-cms')
        ->withServerVariables(['REMOTE_ADDR' => '198.51.100.20'])
        ->get('/')
        ->assertSee('data-view="edit_bar"', false)
        ->assertSee('<span class="avatar" aria-hidden="true" data-slot="account-initial">M</span>', false);
});

/**
 * The account menu in the edit bar of a page of the host.
 */
function siteAccountMenuOf(TestResponse $response): ?Element
{
    $markup = Str::betweenFirst((string) $response->getContent(), '<template shadowrootmode="open" shadowrootclonable>', '</template></made-cms-launcher>');

    return HTMLDocument::createFromString('<!DOCTYPE html><body>'.$markup, LIBXML_NOERROR)->querySelector('.balk-rechts > details.account-site[data-account]');
}

it('puts the account menu in the edit bar in place of the logout link', function (): void {
    useReleaseNotes(['0.2.0' => releaseNote('2026-12-02', new: ['Meta-overzicht'])]);
    runningPackage('v0.2.0');
    $editor = Editor::factory()->withRoles(Role::Admin)->create(['name' => 'Menno Tempelaar', 'email' => 'redacteur@example.com']);

    $response = $this->actingAs($editor, 'made-cms')->get('/');
    $menu = siteAccountMenuOf($response);
    $item = $menu?->querySelector('a[data-account-whats-new]');

    expect($menu?->querySelector('summary')?->getAttribute('aria-label'))->toBe('Accountmenu van Menno')
        ->and($menu?->querySelector('summary')?->getAttribute('data-label'))->toBe('Accountmenu van :name')
        ->and(trim((string) $menu?->querySelector('[data-slot="account-name"]')?->textContent))->toBe('Menno Tempelaar')
        ->and(trim((string) $menu?->querySelector('.accountmenu-kopje .klein')?->textContent))->toBe('Admin · redacteur@example.com')
        ->and($item?->getAttribute('href'))->toBe('/made-cms/whats-new')
        ->and($item?->hasAttribute('hidden'))->toBeFalse()
        ->and($item?->hasAttribute('data-whats-new-open'))->toBeFalse()
        ->and($item?->hasAttribute('target'))->toBeFalse()
        ->and(trim((string) $item?->querySelector('[data-slot="account-version"]')?->textContent))->toBe('versie 0.2.0')
        ->and($item?->querySelector('[data-slot="account-version"]')?->getAttribute('data-label'))->toBe('versie :number')
        ->and($menu?->querySelector('form.uitloggen[data-account-logout]')?->getAttribute('action'))->toBe('/made-cms/logout')
        ->and($menu?->querySelector('form.uitloggen input[name="_token"]')?->getAttribute('value'))->toBe(session()->token());

    $response->assertDontSee('<button type="submit" class="balk-link">', false)
        ->assertDontSee('data-slot="editor"', false)
        ->assertSee('/made-cms/launcher/account.js', false);
});

it('leaves the account menu of a visitor empty until the launcher fills it in after a login', function (): void {
    useReleaseNotes(['0.2.0' => releaseNote('2026-12-02', new: ['Meta-overzicht'])]);
    runningPackage('v0.2.0');

    $response = visitLauncherPageFrom('203.0.113.5');
    $menu = siteAccountMenuOf($response);

    expect($menu?->querySelector('summary')?->getAttribute('aria-label'))->toBe('')
        ->and(trim((string) $menu?->querySelector('[data-slot="account-name"]')?->textContent))->toBe('')
        ->and($menu?->querySelector('a[data-account-whats-new]')?->hasAttribute('hidden'))->toBeTrue()
        ->and(trim((string) $menu?->querySelector('[data-slot="account-version"]')?->textContent))->toBe('');

    $response->assertDontSee('versie 0.2.0', false);
});

it('does not inject the launcher in the edit mode', function (): void {
    Route::middleware('web')->prefix('site')->group(function (): void {
        Route::madeCms(fn (Page $page): string => launcherTestPage());
    });
    Page::factory()->published()->at('/pagina')->create();
    $this->actingAs(Editor::factory()->create(), 'made-cms');

    $this->get('site/pagina')->assertSee('<made-cms-launcher', false);
    $this->get('site/pagina?made-cms=edit')->assertOk()->assertSee('<main>Welkom</main>', false)->assertDontSee('<made-cms-launcher', false);
});

it('links from the edit bar to the start page of the cms', function (): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('/')
        ->assertSee('<a class="balk-link" href="/made-cms/start">Startpagina</a>', false);
});

it('links from the edit bar to the edit shell of the page of the cms', function (): void {
    Route::middleware('web')->prefix('site')->group(function (): void {
        Route::madeCms(fn (Page $page): string => launcherTestPage());
    });
    $page = Page::factory()->published()->at('/pagina')->create();

    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('site/pagina')
        ->assertSee('<a class="balk-link" href="/made-cms/pages/'.$page->id.'/edit" data-edit>Bewerken</a>', false);
});

it('hides the edit link until a visitor on a page of the cms has logged in', function (): void {
    Route::middleware('web')->prefix('site')->group(function (): void {
        Route::madeCms(fn (Page $page): string => launcherTestPage());
    });
    $page = Page::factory()->published()->at('/pagina')->create();

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.5'])
        ->get('site/pagina')
        ->assertSee('data-view="tile"', false)
        ->assertSee('<a class="balk-link" href="/made-cms/pages/'.$page->id.'/edit" data-edit hidden>Bewerken</a>', false);
});

it('offers no edit link on a page of the host that is not a page of the cms', function (): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('/')
        ->assertSee('data-view="edit_bar"', false)
        ->assertDontSee('data-edit', false);
});

it('shows the tile to a visitor who is not logged in', function (): void {
    visitLauncherPageFrom('203.0.113.5')->assertSee('data-view="tile"', false);
});

it('names the current page in the edit bar', function (string $uri, string $page): void {
    config(['app.name' => 'TTV Merwestad']);

    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get($uri)
        ->assertSee('<span class="balk-pagina">'.$page.'</span>', false);
})->with([
    'the page meta tag' => ['named', 'Trainingstijden'],
    'the title without the site name' => ['titled', 'Over ons'],
    'the home page' => ['/', 'Site'],
    'the path' => ['over-ons', 'Over ons'],
]);

it('renders a template for every login step', function (string $step): void {
    visitLauncherPageFrom('203.0.113.5')->assertSee('<template data-step="'.$step.'">', false);
})->with(['email', 'method', 'password', 'code', 'two_factor', 'recovery', 'two_factor_offer', 'done']);

it('never sets up two factor on a page of the site: the offer opens Je account in a tab of its own', function (): void {
    visitLauncherPageFrom('203.0.113.5')
        ->assertDontSee('<template data-step="two_factor_setup">', false)
        ->assertDontSee('<template data-step="recovery_codes">', false)
        ->assertDontSee('data-qr', false)
        ->assertSee('href="/made-cms/account?venster=tweestaps" target="_blank" rel="noopener" data-actie="setup"', false);
});

it('no longer has the routes that set two factor up in the launcher', function (string $uri): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->postJson($uri)
        ->assertNotFound();
})->with(['made-cms/two-factor/setup', 'made-cms/two-factor/confirm']);

it('holds the passkey between the code and the password, hidden until the server offers it to a browser that can', function (): void {
    $content = (string) visitLauncherPageFrom('203.0.113.5')->getContent();
    $method = Str::betweenFirst($content, '<template data-step="method">', '</template>');

    expect($method)->toMatch('/data-methode="code".*data-methode="passkey" hidden.*data-methode="password"/s')
        ->and($method)->toContain('Met passkey')
        ->and($method)->toContain('Touch ID, Face ID of je wachtwoordmanager.')
        ->and($content)->toContain('"passkey_cancelled":"Het venster van je apparaat is gesloten');
});

it('renders the code boxes as three, a slash and three', function (): void {
    $content = (string) visitLauncherPageFrom('203.0.113.5')->getContent();
    $code = Str::betweenFirst($content, '<template data-step="code">', '</template>');

    expect(substr_count($code, 'class="cijfer"'))->toBe(6)
        ->and(substr_count($code, 'autocomplete="one-time-code"'))->toBe(1)
        ->and($code)->toMatch('/(class="cijfer".*){3}\s*<span class="cijfer-slash"/s');
});

it('tells the script where the cms lives, relative to the current host', function (): void {
    $content = (string) visitLauncherPageFrom('203.0.113.5')->getContent();
    $config = json_decode(Str::betweenFirst($content, '<script type="application/json" data-config>', '</script>'), true);

    expect($config['endpoints'])->toMatchArray([
        'session' => '/made-cms/session',
        'email' => '/made-cms/login/email',
        'verify' => '/made-cms/login/code/verify',
        'logout' => '/made-cms/logout',
        'account' => '/made-cms/account',
    ])->and($config['texts']['steps'])->toBe([1 => 'Stap 1 van 3', 2 => 'Stap 2 van 3', 3 => 'Stap 3 van 3', 4 => 'Ingelogd']);
});

it('keeps the csrf token and the greeting out of the page of a visitor', function (): void {
    $editor = Editor::factory()->create(['name' => 'Menno Tempelaar']);
    $device = EditorDevice::value(RememberDevice::run($editor, LoginMethod::Code));

    $response = $this->withCookie(InjectLauncher::COOKIE, $device)
        ->withServerVariables(['REMOTE_ADDR' => '198.51.100.20'])
        ->get('/');

    $response->assertSee('data-view="tile"', false)
        ->assertDontSee(session()->token(), false)
        ->assertDontSee('Menno');
});

it('gives the launcher on the site the theme of the cookie of a visitor, and leaves the root of the site alone', function (?string $cookie, string $theme, string $media): void {
    $request = $cookie === null ? $this : $this->withCookie(ThemeCookie::NAME, $cookie);
    $content = (string) $request->withServerVariables(['REMOTE_ADDR' => '203.0.113.5'])->get('/')->getContent();

    expect($content)->toContain('<made-cms-launcher lang="nl" data-made-cms-theme="'.$theme.'"')
        ->toMatch('/<link rel="stylesheet" href="\/made-cms\/launcher\/launcher-dark\.css\?v=[0-9a-f]{12}" data-theme-dark media="'.preg_quote($media, '/').'">/')
        ->toStartWith('<!DOCTYPE html><html><head>')
        ->not->toContain('data-theme=');
})->with([
    'no cookie' => [null, 'system', '(prefers-color-scheme: dark)'],
    'light' => ['light', 'light', 'not all'],
    'dark' => ['dark', 'dark', 'all'],
]);

it('gives the edit bar on the site the theme of the account of the editor', function (): void {
    $editor = Editor::factory()->withTheme(Theme::Dark)->create();

    $content = (string) $this->actingAs($editor, 'made-cms')->withCookie(ThemeCookie::NAME, 'light')->get('/')->getContent();

    expect($content)->toContain('data-made-cms-theme="dark"')
        ->toMatch('/launcher-dark\.css\?v=[0-9a-f]{12}" data-theme-dark media="all">/');
});

it('offers the theme in the menu of the edit bar on the site, with the token of the session', function (): void {
    $editor = Editor::factory()->withTheme(Theme::Light)->create();

    $form = siteAccountMenuOf($this->actingAs($editor, 'made-cms')->get('/'))?->querySelector('form[data-account-theme]');

    expect($form?->getAttribute('action'))->toBe('/made-cms/account/theme')
        ->and($form?->querySelector('[aria-checked="true"]')?->getAttribute('value'))->toBe('light')
        ->and($form?->querySelector('input[name="_token"]')?->getAttribute('value'))->toBe(session()->token());
});

it('opens Je account in a new tab from the menu of the edit bar on the site', function (): void {
    $item = siteAccountMenuOf($this->actingAs(Editor::factory()->create(), 'made-cms')->get('/'))?->querySelector('a[data-account-page]');

    expect($item?->getAttribute('href'))->toBe('/made-cms/account')
        ->and($item?->getAttribute('target'))->toBe('_blank')
        ->and($item?->getAttribute('rel'))->toBe('noopener');
});

it('leaves the token of the theme to the launcher for a visitor, and checks the theme of the cookie', function (): void {
    $form = siteAccountMenuOf($this->withCookie(ThemeCookie::NAME, 'dark')->withServerVariables(['REMOTE_ADDR' => '203.0.113.5'])->get('/'))
        ?->querySelector('form[data-account-theme]');

    expect($form?->querySelector('input[name="_token"]'))->toBeNull()
        ->and($form?->querySelector('[aria-checked="true"]')?->getAttribute('value'))->toBe('dark');
});

it('links from the edit bar to the edit shell of an article only for an editor who opens the news', function (): void {
    Route::middleware('web')->prefix('site')->group(function (): void {
        Route::madeCms(fn (Page $page): string => launcherTestPage());
    });
    $article = Page::factory()->article(newsOverview())->published()->at('/nieuws/open-dag')->create();

    $this->actingAs(Editor::factory()->withRoles(Role::ContentManager)->create(), 'made-cms')
        ->get('site/nieuws/open-dag')
        ->assertSee('<a class="balk-link" href="/made-cms/pages/'.$article->id.'/edit" data-edit>Bewerken</a>', false);

    $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms')
        ->get('site/nieuws/open-dag')
        ->assertSee('data-view="edit_bar"', false)
        ->assertDontSee('data-edit', false);
});
