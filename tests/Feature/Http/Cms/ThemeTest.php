<?php

declare(strict_types=1);

use Dom\HTMLDocument;
use Illuminate\Support\Facades\Vite;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Enums\Theme;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Cookies\ThemeCookie;

/**
 * What a document of the CMS says of its theme: the attribute of its root, the meta tags and the media of the dark styles.
 *
 * @return array{theme: string|null, scheme: string|null, colors: list<string>, dark: list<array{href: string, media: string|null}>}
 */
function themeOfDocument(string $html): array
{
    $document = HTMLDocument::createFromString($html, LIBXML_NOERROR);
    $colors = [];
    $dark = [];

    foreach ($document->querySelectorAll('meta[name="theme-color"]') as $meta) {
        $colors[] = $meta->getAttribute('media').' '.$meta->getAttribute('content');
    }

    // The dark styles of the login and the link page sit in the shadow root of the launcher, which is a template here.
    $markup = $html;
    preg_match_all('/<link rel="stylesheet" href="([^"]+)"[^>]*data-theme-dark[^>]*>/', $markup, $links, PREG_SET_ORDER);

    foreach ($links as $link) {
        preg_match('/media="([^"]*)"/', $link[0], $media);
        $dark[] = ['href' => (string) strtok($link[1], '?'), 'media' => $media[1] ?? null];
    }

    return [
        'theme' => $document->documentElement?->getAttribute('data-theme'),
        'scheme' => $document->querySelector('meta[name="color-scheme"]')?->getAttribute('content'),
        'colors' => $colors,
        'dark' => $dark,
    ];
}

function themedEditor(Theme $theme): Editor
{
    return Editor::factory()->withRoles(Role::Admin)->withTheme($theme)->create(['email' => 'redacteur@example.com']);
}

it('follows the computer in the shell while the editor keeps the theme of the system', function (): void {
    $html = (string) $this->actingAs(themedEditor(Theme::System), 'made-cms')->get('made-cms/start')->assertOk()->getContent();

    expect(themeOfDocument($html))->toBe([
        'theme' => 'system',
        'scheme' => 'light dark',
        'colors' => ['(prefers-color-scheme: light) #f3f1e8', '(prefers-color-scheme: dark) #0e2b26'],
        'dark' => [['href' => '/made-cms/launcher/cms-dark.css', 'media' => '(prefers-color-scheme: dark)']],
    ]);
});

it('gives every screen of the shell the theme of the account, whatever the cookie of the browser says', function (Theme $theme, string $scheme, string $media, string $color): void {
    $editor = themedEditor($theme);

    foreach (['made-cms/start', 'made-cms/pages'] as $screen) {
        $html = (string) $this->actingAs($editor, 'made-cms')
            ->withCookie(ThemeCookie::NAME, 'system')
            ->get($screen)->assertOk()->getContent();

        expect(themeOfDocument($html))->toBe([
            'theme' => $theme->value,
            'scheme' => $scheme,
            'colors' => ["(prefers-color-scheme: light) {$color}", "(prefers-color-scheme: dark) {$color}"],
            'dark' => [['href' => '/made-cms/launcher/cms-dark.css', 'media' => $media]],
        ]);
    }
})->with([
    'light' => [Theme::Light, 'light', 'not all', '#f3f1e8'],
    'dark' => [Theme::Dark, 'dark', 'all', '#0e2b26'],
]);

it('loads the dark styles right after the styles of the cms, with the nonce', function (): void {
    Vite::useCspNonce('made-test-nonce');

    $html = (string) $this->actingAs(themedEditor(Theme::Dark), 'made-cms')->get('made-cms/start')->getContent();

    expect($html)->toMatch('/<link rel="stylesheet" href="\/made-cms\/launcher\/cms\.css\?v=[0-9a-f]{12}" nonce="made-test-nonce">\s*<link rel="stylesheet" href="\/made-cms\/launcher\/cms-dark\.css\?v=[0-9a-f]{12}" data-theme-dark media="all" nonce="made-test-nonce">/');
});

it('gives the edit shell the theme of the account and leaves the site in its frame alone', function (): void {
    $page = Page::factory()->at('/over-ons')->create();

    $html = (string) $this->actingAs(themedEditor(Theme::Dark), 'made-cms')->get('made-cms/pages/'.$page->id.'/edit')->assertOk()->getContent();

    expect(themeOfDocument($html))->toBe([
        'theme' => 'dark',
        'scheme' => 'dark',
        'colors' => ['(prefers-color-scheme: light) #0e2b26', '(prefers-color-scheme: dark) #0e2b26'],
        'dark' => [['href' => '/made-cms/launcher/cms-dark.css', 'media' => 'all']],
    ]);
});

it('gives the login page the theme of the cookie of the browser', function (?string $cookie, string $theme, string $media): void {
    $request = $cookie === null ? $this : $this->withCookie(ThemeCookie::NAME, $cookie);
    $html = (string) $request->get('made-cms')->assertOk()->getContent();

    expect(themeOfDocument($html))->toMatchArray([
        'theme' => $theme,
        'dark' => [['href' => '/made-cms/launcher/launcher-dark.css', 'media' => $media]],
    ])->and($html)->toContain('<made-cms-launcher lang="nl" data-made-cms-theme="'.$theme.'"');
})->with([
    'no cookie' => [null, 'system', '(prefers-color-scheme: dark)'],
    'light' => ['light', 'light', 'not all'],
    'dark' => ['dark', 'dark', 'all'],
    'a value it does not know' => ['sepia', 'system', '(prefers-color-scheme: dark)'],
]);

it('gives the page of the link in the mail the theme of the cookie, with its colour in the bar of a phone', function (): void {
    $html = (string) $this->withCookie(ThemeCookie::NAME, 'dark')
        ->get('made-cms/login/link/'.str_repeat('a', 64))->assertOk()->getContent();

    expect(themeOfDocument($html))->toBe([
        'theme' => 'dark',
        'scheme' => 'dark',
        'colors' => ['(prefers-color-scheme: light) #0e2b26', '(prefers-color-scheme: dark) #0e2b26'],
        'dark' => [['href' => '/made-cms/launcher/launcher-dark.css', 'media' => 'all']],
    ])->and($html)->toContain('<made-cms-launcher lang="nl" data-made-cms-theme="dark"');
});
