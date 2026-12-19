---
paths:
  - "**/*Login*"
  - "**/*LogIn*"
  - "**/*LogOut*"
  - "**/*LoggedIn*"
  - "**/*LoggedOut*"
  - "**/*TwoFactor*"
  - "**/*Recovery*"
  - "**/*Device*"
  - "**/*Credentials*"
  - "**/*Throttled*"
  - "**/*Confirm*"
  - "**/*Password*"
  - "**/EditorSession.php"
  - "**/EndOutdatedSession.php"
  - "**/AccountDialog.php"
  - "resources/launcher/cms/account/**"
  - "**/StepResponse.php"
  - "**/SessionResponse.php"
  - "src/Http/Launcher/**"
  - "resources/launcher/steps/**"
  - "resources/launcher/login.blade.php"
  - "resources/launcher/link.blade.php"
  - "resources/launcher/launcher.js"
  - "lang/*/launcher.php"
  - "src/CmsPackageServiceProvider.php"
---
# Logging in

Security rules for every way an editor logs in, also a new one: never leak whether an account exists and never make guessing cheaper.

- Login endpoints answer `{step, data, csrf_token}` (`StepResponse`); the server decides the next step and the JSON carries data only. All copy lives in `lang/` and the launcher's step templates.
- Never reveal whether an address has an account: same answer, same message and (with `Timebox`) same time for unknown addresses. Every path of a password login checks exactly one hash (a stand-in from the cache when there is no real one), and login codes are HMACs, so no path hashes more than another.
- Rate limits key on what was typed and the network, never on whether an account exists: the typed address with the network, the network alone, and the typed address alone (across ip addresses), where a browser whose device cookie knows the address counts on its own. The network is the IPv4 address or the IPv6 /64. Only after a right password may a limit key on the editor. One message for every limit.
- A new login code replaces only the code of the same browser (`session_hash`); codes of other browsers keep working.
- Secrets (login codes, link tokens, TOTP secrets) are stored hashed (login codes as an HMAC with the app key) or encrypted and only travel in memory; events and notifications that carry them are handled synchronously and never queued.
- Confirming it is you before a sensitive change (the address, the password, two factor, adding or removing a passkey): `CheckConfirmation` is the one rule for `auth.confirm_minutes`, `RequireConfirmation::for()` guards the route and `AccountDialog` opens the window. Every login where the editor typed something counts as confirmed (`LoggedInResponse::settle()`), a login with "onthoud mij" never does.
- A code that confirms it is you lives in `cms_confirmation_codes`, never in `cms_login_codes`: it can never log anyone in. It follows the rules of a login code (HMAC, bound to the browser, `login_code.ttl_minutes` and `max_attempts`, attempts counted atomically).
- A new or removed password logs out the other devices through `cms_editors.sessions_valid_from` and a cleared `remember_token`; `EndOutdatedSession` logs out a session that started before it on that device only (`LogOutEditor` with `onlyThisDevice`), never the user of the site. A session without a start counts while `sessions_valid_from` is empty, so an update logs nobody out. Removing the password clears two factor in the same write and under the same lock (`RemovePassword`): two factor belongs to the password.
- Two factor is set up, managed and turned off on Je account only, never in the launcher on a page of the site, where the scripts of the site run along. A key that is not confirmed lives only encrypted in the session of that browser (`EditorSession`) and is stored by `ConfirmTwoFactor` together with the recovery codes once a code from the app matches it; the recovery codes show once, from an encrypted flash. Clearing two factor is `ClearTwoFactor`, on a row its caller locked. Turning it on or off, new recovery codes and a used recovery code each mail the editor (`MailAccountChange`).
- A new address counts only after a code mailed to it, typed in the browser that asked (`ConfirmEmailChange`). The code lives in `cms_email_changes`, never in `cms_login_codes`, and follows the rules of a login code. An address that is taken gets the same answer and no mail; `CheckEmailTaken` is the one rule for a taken address, also for the old address while "Dit was ik niet" works (`auth.email_undo_hours`). That link works once and only through a button on its page, never on opening it; it puts the old address back and clears the password, two factor, the passkeys and every session, like removing the password, and logs nobody in (`UndoEmailChange`).
- `Support\Passkeys` is the one place that knows WebAuthn: the relying party (the host of `app.url` without `www.`), the origins (from `app.url`, never the Host of the request), the options and the checks. A passkey asks user verification, so it needs no code from the app. `supported()` is false on an ip address and without https (except `localhost`); then nothing offers a passkey.
- A passkey login never leaks an account: the options hold no `allowCredentials` and no editor, the server finds the editor by the passkey and refuses with one answer, in one `Timebox`, a passkey that is unknown, of another typed address, wrongly signed or whose counter went back (a copy). The challenge lives in the session (`LoginSession`, `EditorSession`), works once and lapses after `Passkeys::TIMEOUT_SECONDS`.
- Passkeys are added (after confirming it is you), renamed and removed on Je account only, never in the launcher; adding locks the editor row and refuses past `StartPasskeyRegistration::MAX_PASSKEYS`. Adding and removing mail the editor (`MailAccountChange`); removing the password keeps them. A login with a passkey goes through `LogInEditor` like every other way, so whatever stops an editor from logging in (revoking, when it comes) stops a passkey too.
