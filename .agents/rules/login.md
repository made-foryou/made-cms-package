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
