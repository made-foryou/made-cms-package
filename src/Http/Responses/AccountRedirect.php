<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Made\CmsPackage\Http\Cms\AccountDialog;
use Made\CmsPackage\Http\Launcher\Endpoints;
use Made\CmsPackage\Http\Session\EditorSession;

/**
 * Back to the card of Je account a form came from, or on to one of its windows: the card Naam says once that it is
 * saved, the card Inloggen that the password is. Every window is an address of the page (?venster=), opened in the card
 * Inloggen, so a refusal goes back to the window it came from.
 */
final class AccountRedirect
{
    public const string NAME = 'made-cms-naam';

    public const string LOGIN = 'made-cms-inloggen';

    private const string RENAMED = 'made-cms-package.account.renamed';

    private const string PASSWORD_SAVED = 'made-cms-package.account.password_saved';

    /**
     * The card Naam, where a refused name goes back to.
     */
    public static function url(): string
    {
        return route('made-cms-package.account').'#'.self::NAME;
    }

    public static function renamed(): RedirectResponse
    {
        return redirect()->to(self::url())->with(self::RENAMED, true);
    }

    public static function justRenamed(Request $request): bool
    {
        return $request->hasSession() && $request->session()->get(self::RENAMED) === true;
    }

    /**
     * The card Inloggen: absolute for a redirect, else as a link in the page.
     */
    public static function login(bool $absolute = true): string
    {
        return self::account([], $absolute);
    }

    /**
     * A window of Je account, such as AccountDialog::PASSWORD.
     *
     * @param  array<string, string>  $query
     */
    public static function window(string $window, array $query = [], bool $absolute = true): string
    {
        return self::account(['venster' => $window, ...$query], $absolute);
    }

    /**
     * The window that asks the editor to confirm it is them, before the window it is for (null for none), with the
     * field of a code by mail once that was sent.
     */
    public static function confirm(?string $for, bool $code = false): string
    {
        return self::window(AccountDialog::CONFIRM, array_filter(['voor' => $for, 'met' => $code ? 'code' : null]));
    }

    /**
     * Confirmed: on to the window it was for, else back to the card Inloggen.
     */
    public static function confirmed(Request $request, ?string $for): RedirectResponse
    {
        EditorSession::of($request)->verify();

        return redirect()->to($for === null ? self::login() : self::window($for));
    }

    public static function codeSent(?string $for): RedirectResponse
    {
        return redirect()->to(self::confirm($for, code: true));
    }

    /**
     * The password is set or changed on this device: its session counts from now and it just proved it is the editor,
     * so only the other devices are logged out.
     */
    public static function passwordSaved(Request $request, bool $replaced): RedirectResponse
    {
        $session = EditorSession::of($request);
        $session->start();
        $session->verify();

        return redirect()->to(self::login())->with(self::PASSWORD_SAVED, $replaced ? 'changed' : 'set');
    }

    /**
     * Whether the password was saved right before: 'set' (the first one), 'changed' or null.
     */
    public static function savedPassword(Request $request): ?string
    {
        $saved = $request->hasSession() ? $request->session()->get(self::PASSWORD_SAVED) : null;

        return in_array($saved, ['set', 'changed'], true) ? $saved : null;
    }

    /**
     * A window asked too often: back to it, with how long to wait under its field.
     *
     * @param  array<string, mixed>  $headers
     */
    public static function throttled(Request $request, array $headers): RedirectResponse
    {
        $for = AccountDialog::after($request->input('voor'));

        [$url, $field] = match (true) {
            $request->routeIs('made-cms-package.account.password') => [self::window(AccountDialog::PASSWORD), 'password'],
            $request->routeIs('made-cms-package.account.confirm.password') => [self::confirm($for), 'password'],
            default => [self::confirm($for, code: true), 'code'],
        };

        return redirect()->to($url)->withErrors([$field => ThrottledResponse::message($headers)]);
    }

    /**
     * @param  array<string, string>  $query
     */
    private static function account(array $query, bool $absolute): string
    {
        return ($absolute ? route('made-cms-package.account', $query) : Endpoints::url('made-cms-package.account', $query)).'#'.self::LOGIN;
    }
}
