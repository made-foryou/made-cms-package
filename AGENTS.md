# Made Cms Package

This repository is a Laravel package. Keep the package focused, idiomatic, and easy for Laravel developers to install, test, and maintain.

This file holds the rules that the code does not make obvious. What a host or editor gets is in `README.md`, who opens which screen in `docs/rollen-en-schermen.md`, the scan result in `docs/scanresultaat.md`; the local skills hold the placement table and the testing details. When a rule names one class as *the one place* for something (a standing, a measure, who may do what), everything reads it there and never writes a second rule.

## Topics

The rules of each topic live in a file of their own in `.claude/rules/`. Claude Code loads one by itself once it reads or changes a file of that topic; any other agent, and Claude while it is still planning, reads the file before changing anything of its topic:

- `.claude/rules/login.md`: logging in, login codes and links, two factor, rate limits. Security rules: always read it before touching a way to log in.
- `.claude/rules/launcher.md`: the launcher on the site, the shell of the CMS screens, the theme, the (dark) stylesheets, the account menu, the workbench pages.
- `.claude/rules/whats-new.md`: Wat is er nieuw, the notes per version and the mail after an update.
- `.claude/rules/strips.md`: strip types, page types, fields, headings and emphasis, rendering strips for a visitor.
- `.claude/rules/pages.md`: drafts, publishing, versions, planned publication, addresses, the tree, serving pages, the edit mode, redirects and dead doors.
- `.claude/rules/links.md`: link destinations, where links are used, the link check.
- `.claude/rules/findability.md`: how Google sees a page, attention points, proposals, the overviews of work, alt texts, the sitemap, robots.txt, the traffic counts.
- `.claude/rules/media.md`: the media library, files on the disk, versions, cropping, where a file is used, the upload field, the picker and the library screen.
- `.claude/rules/edit-shell.md`: the edit shell, its side panel, opbouw, Koppen and bar.
- `.claude/rules/scan.md`: the scan of a site and generating strip types.
- `.claude/rules/news.md`: collections, their articles, the overview page, the screen of a page.
- `.claude/rules/forms.md`: forms, their fields, their state and who gets a submission.

A new rule goes into the file of its topic; only a rule that holds for the whole package belongs here.

## Package Conventions

- Use Laravel-native package APIs and the existing service provider shape before adding abstractions; add only the files and dependencies the behaviour needs.
- Keep package names, namespaces, Composer metadata, publish tags, documentation, and examples aligned with `made-foryou/made-cms-package`.
- The agreed extension points are Actions, custom Eloquent Builders, Data objects, the site's strip types (`Content\Strips\StripType`), its page types (`Content\PageTypes\PageType`) and its collection (`Content\Collections\Collection`); no other helper abstractions unless the extension point is real.
- Tests prove observable package behaviour through public APIs, service provider wiring, commands, routes, published resources, and documentation promises.
- What ships with the package (code, comments, `lang/`, the Boost skills, README, CHANGELOG) names no client or site MADE built: examples use `example.org` and made-up names (`tests/Unit/Docs/NoClientContentTest.php`). Tests, docs and the workbench stay at home.
- Every change a host or editor notices (public API, routes, config, migrations, commands, translations, screens) gets a line under `## [Unreleased]` in `CHANGELOG.md` in the same change: one heading per type in the order Added, Changed, Deprecated, Removed, Fixed, Security; a breaking change says what the host has to do. Internal refactors and tests stay out.

## Architecture

- Work test-first: write the failing test in the mirrored `tests/` path, make it pass, then run `composer analyse` and `composer test`.
- `src/` is organised per bounded context (`Access`, `Content`, `Forms`); technical layers (`Http`, `Console`, `Support`) live outside them. The media library, `Strips`, `PageTypes`, `Scan`, `Sitemap`, `Attention` and `Suggestions` belong to `Content`. Create a folder with its first class, never empty.
- Contexts never import each other and never use `Http`, `Console` or the service provider; they communicate through events. `Support` holds final, context-free helpers (`Site`, `MediaLink`, `HttpProbe`, `InstalledPackage`, `ReleaseNotes`, `PublishedMigrations`, `MailFrom`, …) and never uses a context, `Http` or `Console`.
- Actions are the only place for writes and business rules, also for decisions without a write (who sees the launcher): `final`, `use AsAction`, a typed `handle()`, invoked as `Action::run(...)`, a Data object as input. No `asController`, `asListener`, `asJob`, `asCommand`, `rules()` or `Illuminate\Http`.
- Models only represent a table row: `$table`, `$timestamps`, `$fillable`, `$hidden`, `casts()`, relations, `newEloquentBuilder()`, `newFactory()`. No business logic, no facades. `Editor` also implements `Authenticatable` through its trait.
- Reads go through custom Eloquent Builders (`Page::query()->published()`), one per model, `final`, suffix `Builder`. No repositories, no ad-hoc queries in Actions or controllers.
- Data objects are `final readonly` plain PHP classes. Events are `final` and `Dispatchable`; Content events implement `ShouldDispatchAfterCommit`, so listeners run after the commit (also of a host's transaction). Enums are string-backed. Exceptions are `final`.
- Content gives facts and ids, never words, links or screens: Http makes the texts (`lang/`) and decides where an action leads.
- Code identifiers are English. UI text is Dutch in `lang/nl` with an English fallback in `lang/en`, never in JS or JSON. Tables use the `cms_` prefix.
- Do not use Eloquent class attributes such as `#[Table]` or `#[UseEloquentBuilder]`: every model declares its table, builder and factory the same way, through `$table`, `newEloquentBuilder()` and `newFactory()`.
- Adding a context: add it to `contexts()` in `tests/Pest.php` and start with one Model and one Action, both tested.
- Arch tests in `tests/Arch/` enforce these rules; a failing arch test means the code is wrong, not the test.

## Database

- Migrations live in `database/migrations` (`create_cms_*_table`), factories in `database/factories/<Context>/`.
- Never change an existing migration: hosts published and ran them. Every schema change is a new migration with a later timestamp (`add_<columns>_to_cms_<table>_table`) and a `down()` that undoes it; it fills in a column a row cannot be without for the rows that exist, and gets a CHANGELOG line telling the host to publish the migrations again and run `migrate`. The provider publishes through `Support\PublishedMigrations` (skips one the host has under any date), never `publishesMigrations()`.
- The tests run on SQLite, MySQL 8.4 and PostgreSQL and never count on one of them (`toBeStoredAs()`, `quoted()`, `missingId()`, an `orderBy` on every list; see `package-testing`).
- A write that the database may refuse and that is caught (a unique index as last guard) runs in its own `DB::transaction()`: PostgreSQL aborts the whole transaction around a refused statement.
- A row that two requests may create at once comes with `insertOrIgnore` and then a read or `increment`, never an upsert of an expression (PostgreSQL calls the bare column ambiguous). A column of a unique index is never null (`''` for none).
- A write that must not move `updated_at` (a seen version, the theme, a link check, the use of a redirect) goes through `toBase()`.
- An Action that changes a row reads it again with `lockForUpdate` inside its transaction and decides from that, never from the model the route hands it. Locks keep a fixed order: pages by id, then their redirects (`PageBuilder::lockedForChange()`); files with a shared lock in id order (`MediaBuilder::lockedForUsage()`) before their places. Read redirects at an address without a lock: a locking read of an address that is not there locks a gap on MySQL.

## Access

- The CMS has its own editors (`cms_editors`, `Access\Models\Editor`) and session guard (`made-cms-package.auth.guard`, default `made-cms`), next to the host's guards. It never reads or changes the host's users table, guards or login.
- Editors hold fixed roles (`Access\Enums\Role`); `Admin` opens every screen, also screens added later. Which role opens which screen lives only in `Role::screens()`. A new screen is a `Screen` case, granted there, with its `ScreenGroup` in `Screen::group()` (the cases of a group follow each other).
- `docs/rollen-en-schermen.md` explains who opens which screen and marks access decided but not built (○); a change to `Role::screens()` updates its matrix in the same change (`tests/Unit/Docs/RolesDocumentTest.php`).
- Every screen has a route `made-cms/<screen>` with `EnsureScreenAccess::using(Screen::X)` (more than one screen only for an action that stands on more than one); until it is built, the loop in the routes file sends it to `UpcomingScreenController`. Pages for every logged-in editor (start, Wat is er nieuw, the theme) use `EnsureEditor`.
- Menus and dashboards list `ListScreens::run($editor)`, grouped by `Screen::group()`; hiding a menu item is UI only, the route middleware is the authorisation. The blocks of the start page are samples in `Http\Cms\StartPageSample` until the contexts deliver them, marked Voorbeeld and never linking to a screen the editor does not open.
- Roles change only through `AssignRoles`: the editor needs the `Editors` screen, only an admin gives or takes `Admin`, the last admin keeps it, every editor keeps a role.
- `Content` never checks roles: Http decides what an editor may (`Visitor::choosesHeadingLevels()`) and hands it to the Action. Content holds only editor ids (`created_by`, `updated_by`, `uploaded_by`, `replaced_by`); a screen gets the names from `Access\Actions\NameEditors`, run by Http next to the Content Action.

## Http

- Controllers stay as empty as possible: a FormRequest in `src/Http/Requests/<Context>/` (final, suffix `Request`, extends `LauncherRequest`) validates, holds the translated messages and turns the input into context Data with `toData()`; the controller runs one Action and returns a Response class from `src/Http/Responses/`. A refusal of an Action becomes a field error through `$request->reject($field, $error)`, which goes back to `getRedirectUrl()`, so a card keeps its fragment. The editor goes along as `LauncherRequest::editorId()`.
- CMS screens use plain HTML forms (`@csrf`, `@method`), no JSON, except the edit shell, the media library, the page tree and the order of the categories (a post would reload the frame, stop uploads or take the focus). A success redirects through a Response class (`PageRedirect`, …) with a flash notice, or back at the fragment of its card, which says once what happened.
- A screen never refuses its address: what its request does not know it leaves out. Filters, searches and rounds live in the address only.
- A script never decides: rules, addresses, texts and plurals come from the server (`data-config` JSON, `<template>`s); a script only mirrors a limit or pattern it is handed.
- Moments are read and shown in `app.timezone` through `Day`. Absolute addresses come from `app.url` (`Site::url()`, `Site::absolute()`), never from the Host of the request.
- Listeners and notifications run synchronously and are never queued; work after the answer uses `defer(..., always: true)` (the provider prepends `InvokeDeferredCallbacks` to a kernel that lacks it). Every mail of the CMS sends from `Support\MailFrom` with the partials `mail/partials/brand` and `mail/partials/footer`; only a mail of the site to a visitor (the confirmation of a form) sends from `mail.from.address` with the name of the site, without the brand of the CMS, in a view the site publishes. The workbench shows them at `werkbank/mail/*`.
- Http middleware the host must get without configuration is appended to the kernel's `web` group via `callAfterResolving(Kernel)`, never pushed onto the router.

## Quick Commands

- Full validation: `composer test`
- Formatting check: `composer lint:check`
- Static analysis: `composer analyse`
- Pest tests: `composer test:unit` (without the browser tests)
- Browser tests: `composer test:browser` (once: `npm ci && npx playwright install chromium`)
- On MySQL or PostgreSQL: `DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3306 DB_USERNAME=root DB_PASSWORD= composer test:unit` (or `pgsql`)
- Workbench build: `composer build`
- Workbench server: `composer serve`

## Local Skills

- `plan-skill`: use to turn a Linear issue (MADE-n) into a complete implementation plan, with the open choices settled one question at a time, before any code is written.
- `package-architecture`: use when adding Actions, Models, Builders, Data, Events, Enums or Exceptions to a context, or when adding a new context.
- `package-scaffold`: use when adding package capabilities or wiring them through the service provider, including commands, migrations, routes, config, views, translations, assets, middleware, publish tags, workbench files, and console-only behavior.
- `package-testing`: use when adding or changing package tests with Pest 4/5 and Orchestra Testbench.
- `package-release`: use when preparing changelog, release notes, tags, or GitHub release workflow changes.
- `package-compatibility`: use when reviewing code, dependencies, or CI against the PHP and Laravel support matrix.
- `package-generate-skill`: use when updating the bundled Boost skill from the package implementation, README, and examples.
