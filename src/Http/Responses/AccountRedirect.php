<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Made\CmsPackage\Access\Data\RecoveryCodes;
use Made\CmsPackage\Access\Models\EmailChange;
use Made\CmsPackage\Http\Cms\AccountDialog;
use Made\CmsPackage\Http\Launcher\Endpoints;
use Made\CmsPackage\Http\Launcher\Visitor;
use Made\CmsPackage\Http\Session\EditorSession;

/**
 * Back to the card of Je account a form came from, or on to one of its windows: the card Naam says once that it is
 * saved, the card Inloggen that the password is. Every window is an address of the page (?venster=), opened in the card
 * it belongs to (E-mailadres for the address, else Inloggen), so a refusal goes back to the window it came from.
 */
final class AccountRedirect
{
    public const string NAME = 'made-cms-naam';

    public const string LOGIN = 'made-cms-inloggen';

    public const string EMAIL = 'made-cms-e-mailadres';

    private const string RENAMED = 'made-cms-package.account.renamed';

    private const string LOGIN_NOTICE = 'made-cms-package.account.login_notice';

    private const string EMAIL_CHANGED = 'made-cms-package.account.email_changed';

    /**
     * What happened to how the editor logs in right before, for the notice in the card Inloggen.
     */
    private const array LOGIN_NOTICES = ['set', 'changed', 'removed', 'removed_two_factor', 'two_factor_off'];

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
     * The card E-mailadres: absolute for a redirect, else as a link in the page.
     */
    public static function email(bool $absolute = true): string
    {
        return self::account([], $absolute, self::EMAIL);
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
        return self::passwordDone($request, $replaced ? 'changed' : 'set');
    }

    /**
     * The password is removed on this device, with two factor when that was on; as after a new password only the
     * other devices are logged out.
     */
    public static function passwordRemoved(Request $request, bool $twoFactorOff): RedirectResponse
    {
        return self::passwordDone($request, $twoFactorOff ? 'removed_two_factor' : 'removed');
    }

    /**
     * Two factor is on: the recovery codes that came with it show once, in their window.
     */
    public static function twoFactorEnabled(Request $request, RecoveryCodes $codes): RedirectResponse
    {
        $session = EditorSession::of($request);
        $session->forgetTwoFactorSetup();
        $session->showRecoveryCodes(Visitor::requireEditor($request)->id, $codes, enabled: true);

        return redirect()->to(self::window(AccountDialog::RECOVERY_CODES));
    }

    /**
     * New recovery codes replaced the old ones: they show once, in their window.
     */
    public static function recoveryCodesMade(Request $request, RecoveryCodes $codes): RedirectResponse
    {
        EditorSession::of($request)->showRecoveryCodes(Visitor::requireEditor($request)->id, $codes, enabled: false);

        return redirect()->to(self::window(AccountDialog::RECOVERY_CODES));
    }

    /**
     * A code is on its way to the new address: its field, in the window of the code.
     */
    public static function emailCodeSent(): RedirectResponse
    {
        return redirect()->to(self::window(AccountDialog::EMAIL_CODE));
    }

    /**
     * The address changed: the window says once what happened, from the new and the old address.
     */
    public static function emailChanged(EmailChange $change): RedirectResponse
    {
        return redirect()->to(self::window(AccountDialog::EMAIL_DONE))
            ->with(self::EMAIL_CHANGED, ['email' => $change->email, 'previous' => $change->previous_email]);
    }

    /**
     * The new and the old address of a change right before, or null.
     *
     * @return array{email: string, previous: string}|null
     */
    public static function changedEmail(Request $request): ?array
    {
        $changed = $request->hasSession() ? $request->session()->get(self::EMAIL_CHANGED) : null;

        return is_array($changed) && is_string($changed['email'] ?? null) && is_string($changed['previous'] ?? null)
            ? ['email' => $changed['email'], 'previous' => $changed['previous']]
            : null;
    }

    public static function twoFactorDisabled(): RedirectResponse
    {
        return redirect()->to(self::login())->with(self::LOGIN_NOTICE, 'two_factor_off');
    }

    /**
     * What happened to how the editor logs in right before: the password 'set' (the first one), 'changed', 'removed',
     * 'removed_two_factor', two factor 'two_factor_off', or null.
     */
    public static function loginNotice(Request $request): ?string
    {
        $notice = $request->hasSession() ? $request->session()->get(self::LOGIN_NOTICE) : null;

        return in_array($notice, self::LOGIN_NOTICES, true) ? $notice : null;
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
            $request->routeIs('made-cms-package.account.two-factor') => [self::window(AccountDialog::TWO_FACTOR), 'code'],
            $request->routeIs('made-cms-package.account.email') => [self::window(AccountDialog::EMAIL), 'email'],
            $request->routeIs('made-cms-package.account.email.verify') => [self::window(AccountDialog::EMAIL_CODE), 'code'],
            $request->routeIs('made-cms-package.account.confirm.password') => [self::confirm($for), 'password'],
            default => [self::confirm($for, code: true), 'code'],
        };

        return redirect()->to($url)->withErrors([$field => ThrottledResponse::message($headers)]);
    }

    /**
     * This session counts from now and just proved it is the editor, so the logout of the other devices (a session
     * that started before sessions_valid_from) passes it by.
     */
    private static function passwordDone(Request $request, string $notice): RedirectResponse
    {
        $session = EditorSession::of($request);
        $session->start();
        $session->verify();

        return redirect()->to(self::login())->with(self::LOGIN_NOTICE, $notice);
    }

    /**
     * @param  array<string, string>  $query
     */
    private static function account(array $query, bool $absolute, ?string $card = null): string
    {
        $card ??= AccountDialog::ofEmail($query['voor'] ?? $query['venster'] ?? null) ? self::EMAIL : self::LOGIN;

        return ($absolute ? route('made-cms-package.account', $query) : Endpoints::url('made-cms-package.account', $query)).'#'.$card;
    }
}
