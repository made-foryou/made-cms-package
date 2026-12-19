<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Made\CmsPackage\Access\Actions\CreateEditor;
use Made\CmsPackage\Access\Data\NewEditor;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Tests\Fixtures\Passkeys\FakeAuthenticator;

beforeEach(function (): void {
    useWorkbenchSite();

    config([
        'app.url' => 'http://localhost',
        'made-cms-package.launcher.allowed_ips' => ['127.0.0.1', '::1'],
    ]);

    Page::factory()->published()->at('/')->create(['title' => 'Home']);

    $editor = CreateEditor::run(new NewEditor(email: 'editor@example.com', name: 'Sanne de Vries', password: 'password', roles: [Role::Admin]));

    // The device of the editor, and one whose passkey the site never stored. The browser asks them through a route
    // of the test, so the launcher talks to navigator.credentials as it would to a real device; they sign for the
    // origin the browser server answers on.
    $device = new FakeAuthenticator(origin: 'http://localhost');
    $device->registerFor($editor);
    $stranger = new FakeAuthenticator(origin: 'http://localhost');

    Route::post('_test/passkey/{device}', function (Request $request, string $name) use ($device, $stranger) {
        $authenticator = $name === 'stranger' ? $stranger : $device;
        $authenticator->origin = $request->getSchemeAndHttpHost();

        return response($authenticator->get($request->getContent()), 200, ['Content-Type' => 'application/json']);
    });
});

/**
 * A browser that hands the request to the device behind the route of the test, or one whose device window closes.
 */
function fakePasskeyBrowser(string $device = 'editor'): string
{
    $answer = $device === 'closed'
        ? "Promise.reject(new DOMException('Closed', 'NotAllowedError'))"
        : "fetch('/_test/passkey/{$device}', { method: 'POST', body: JSON.stringify(publicKey) }).then((response) => response.json()).then((json) => ({ toJSON: () => json }))";

    return <<<JS
        () => {
            window.PublicKeyCredential ??= function () {};
            PublicKeyCredential.parseRequestOptionsFromJSON = (options) => options;
            navigator.credentials.get = ({ publicKey }) => {$answer};
        }
        JS;
}

function openLauncherAtMethod(string $browser): mixed
{
    // A passkey belongs to a domain, never to an ip address.
    $page = visit('/')->withHost('localhost');
    $page->script("() => localStorage.setItem('made-cms-launcher-intro', '1')");
    $page->refresh();
    $page->script($browser);

    return $page->click('.beheer')
        ->type('#made-cms-email', 'editor@example.com')
        ->click('form[data-form="email"] button[type="submit"]');
}

it('logs an editor in with a passkey, without a code from the app', function (): void {
    $page = openLauncherAtMethod(fakePasskeyBrowser())
        ->assertVisible('[data-methode="passkey"]')
        ->assertSeeIn('[data-methode="passkey"]', 'Met passkey')
        ->click('[data-methode="passkey"]');

    expect($page->script(waitUntil("document.querySelector('made-cms-launcher')?.dataset.view === 'edit_bar'")))->toBeTrue();

    $page->assertNoJavaScriptErrors();
});

it('keeps the editor at the step how when the window of the device closes', function (): void {
    openLauncherAtMethod(fakePasskeyBrowser('closed'))
        ->click('[data-methode="passkey"]')
        ->assertSeeIn('[data-algemeen]', __('made-cms-package::launcher.method.passkey.cancelled'))
        ->assertVisible('[data-methode="code"]')
        ->assertNoJavaScriptErrors();
});

it('says once that it did not work when the site does not know the passkey', function (): void {
    openLauncherAtMethod(fakePasskeyBrowser('stranger'))
        ->click('[data-methode="passkey"]')
        ->assertSeeIn('[data-algemeen]', __('made-cms-package::launcher.errors.passkey_invalid'))
        ->assertVisible('[data-methode="passkey"]')
        ->assertNoJavaScriptErrors();
});

it('leaves the passkey out in a browser that cannot use one', function (): void {
    openLauncherAtMethod('() => { delete window.PublicKeyCredential; }')
        ->assertVisible('[data-methode="code"]')
        ->assertVisible('[data-methode="password"]')
        ->assertMissing('[data-methode="passkey"]')
        ->assertNoJavaScriptErrors();
});
