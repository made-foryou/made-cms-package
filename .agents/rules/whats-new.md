---
paths:
  - "**/*WhatsNew*"
  - "**/*whats-new*"
  - "**/*whats_new*"
  - "**/*ReleaseNote*"
  - "**/*SiteVersion*"
  - "**/*NoteVersion*"
  - "**/*RunningVersion*"
  - "**/*InstalledPackage*"
  - "**/*UpdateMail*"
  - "**/*SiteUpdate*"
  - "**/*MailFrom*"
  - "resources/views/mail/**"
  - "resources/launcher/cms/partials/releases.blade.php"
  - "lang/*/releases.php"
  - "lang/*/mail.php"
---
# Wat is er nieuw and the update mail

Rules for the notes per version, what an editor has not seen yet, and the mail to the owners after an update.

- The notes for editors live per version in `lang/{nl,en}/releases.php`, every item under a key of its own and never a list (a host's copy merges with `array_replace_recursive`); `tests/Unit/Docs/ReleaseNotesDocumentTest.php` checks that every released version has notes with its date.
- `Support\InstalledPackage` and `Support\ReleaseNotes` are singletons of the provider (tests: `runningPackage()`, `useReleaseNotes()`). `FindRunningVersion` is the one rule for the version that counts; never compare with the installed version yourself.
- `NoteSiteVersion` stores when this site first ran a version (`cms_site_versions`); only the insert that made the row dispatches `SiteVersionNoted`, so servers at once send one mail. `made-cms:note-version` runs every five minutes. A test that counts the queries of a screen calls `noteRunningVersion()` first.
- `DescribeWhatsNew` is the one rule for what is news to an editor (`cms_editors.whats_new_seen`, `null` counts as `SEEN_BEFORE`; a version that only fixes is never news). Only `MarkWhatsNewSeen` writes it and never lowers it; `CreateEditor` starts at the running version. Opening the page or the panel is reading it.
- `Http\Cms\ReleaseNoteCards` is the one place that turns `WhatsNew` into what the page, the panel, the card on Start and the line in the edit bar show; whether an item links is decided per editor from `ListScreens`, never in the notes.
- The page and the panel fold with the same partial (`cms/partials/releases.blade.php`) and script (`whats-new.js`): every version but the one that runs folds, and what is open is `ReleaseNoteCards` (on the page, which notes the version as seen before it is read, only the version that runs). The server renders a folded version folded and its button `hidden`; the script only shows the buttons and opens and closes, so without a script nothing folds away while the page loads.
- `ListUpdateMails` is the one rule for who gets the mail after an update (production, `mail.updates`, a version from a tag, every `Role::Owner` whatever the domain of their address, while `DescribeWhatsNew` gives that version with news no mail told before: the news of that version, or of a version the site never ran, because a version it ran had its mail then). `MailSiteUpdate` sends after the answer, each mail inside `rescue()`.
