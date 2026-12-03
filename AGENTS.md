# Made Cms Package

This repository is a Laravel package. Keep the package focused, idiomatic, and easy for Laravel developers to install, test, and maintain.

This file holds the rules that the code does not make obvious. What a host or editor gets is in `README.md`, who opens which screen in `docs/rollen-en-schermen.md`, the scan result in `docs/scanresultaat.md`; the local skills hold the placement table and the testing details. When a rule names one class as *the one place* for something (a standing, a measure, who may do what), everything reads it there and never writes a second rule.

## Package Conventions

- Use Laravel-native package APIs and the existing service provider shape before adding abstractions; add only the files and dependencies the behaviour needs.
- Keep package names, namespaces, Composer metadata, publish tags, documentation, and examples aligned with `made-foryou/made-cms-package`.
- The agreed extension points are Actions, custom Eloquent Builders, Data objects, the site's strip types (`Content\Strips\StripType`) and its page types (`Content\PageTypes\PageType`); no other helper abstractions unless the extension point is real.
- Tests prove observable package behaviour through public APIs, service provider wiring, commands, routes, published resources, and documentation promises.
- Every change a host or editor notices (public API, routes, config, migrations, commands, translations, screens) gets a line under `## [Unreleased]` in `CHANGELOG.md` in the same change: one heading per type in the order Added, Changed, Deprecated, Removed, Fixed, Security; a breaking change says what the host has to do. Internal refactors and tests stay out.

## Architecture

- Work test-first: write the failing test in the mirrored `tests/` path, make it pass, then run `composer analyse` and `composer test`.
- `src/` is organised per bounded context (`Access`, `Content`); technical layers (`Http`, `Console`, `Support`) live outside them. The media library, `Strips`, `PageTypes`, `Scan`, `Sitemap`, `Attention` and `Suggestions` belong to `Content`. Create a folder with its first class, never empty.
- Contexts never import each other and never use `Http`, `Console` or the service provider; they communicate through events. `Support` holds final, context-free helpers (`Site`, `MediaLink`, `HttpProbe`, `InstalledPackage`, `ReleaseNotes`, `PublishedMigrations`, `MailFrom`, …) and never uses a context, `Http` or `Console`.
- Actions are the only place for writes and business rules, also for decisions without a write (who sees the launcher): `final`, `use AsAction`, a typed `handle()`, invoked as `Action::run(...)`, a Data object as input. No `asController`, `asListener`, `asJob`, `asCommand`, `rules()` or `Illuminate\Http`.
- Models only represent a table row: `$table`, `$timestamps`, `$fillable`, `$hidden`, `casts()`, relations, `newEloquentBuilder()`, `newFactory()`. No business logic, no facades. `Editor` also implements `Authenticatable` through its trait.
- Reads go through custom Eloquent Builders (`Page::query()->published()`), one per model, `final`, suffix `Builder`. No repositories, no ad-hoc queries in Actions or controllers.
- Data objects are `final readonly` plain PHP classes. Events are `final` and `Dispatchable`; Content events implement `ShouldDispatchAfterCommit`, so listeners run after the commit (also of a host's transaction). Enums are string-backed. Exceptions are `final`.
- Content gives facts and ids, never words, links or screens: Http makes the texts (`lang/`) and decides where an action leads.
- Code identifiers are English. UI text is Dutch in `lang/nl` with an English fallback in `lang/en`, never in JS or JSON. Tables use the `cms_` prefix.
- Do not use Eloquent class attributes such as `#[Table]` or `#[UseEloquentBuilder]`; Laravel 12.0 is still supported.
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
- Menus and dashboards list `ListScreens::run($editor)`, grouped by `Screen::group()`; hiding a menu item is UI only, the route middleware is the authorisation. The blocks of the start page are samples in `Http\Cms\StartPageSample` until the contexts deliver them, never linking to a screen the editor does not open.
- Roles change only through `AssignRoles`: the editor needs the `Editors` screen, only an admin gives or takes `Admin`, the last admin keeps it, every editor keeps a role.
- `Content` never checks roles: Http decides what an editor may (`Visitor::choosesHeadingLevels()`) and hands it to the Action. Content holds only editor ids (`created_by`, `updated_by`, `uploaded_by`, `replaced_by`); a screen gets the names from `Access\Actions\NameEditors`, run by Http next to the Content Action.

## Logging in

- Login endpoints answer `{step, data, csrf_token}` (`StepResponse`); the server decides the next step and the JSON carries data only. All copy lives in `lang/` and the launcher's step templates.
- Never reveal whether an address has an account: same answer, same message and (with `Timebox`) same time for unknown addresses. Every path of a password login checks exactly one hash (a stand-in from the cache when there is no real one), and login codes are HMACs, so no path hashes more than another.
- Rate limits key on what was typed and the network, never on whether an account exists: the typed address with the network, the network alone, and the typed address alone (across ip addresses), where a browser whose device cookie knows the address counts on its own. The network is the IPv4 address or the IPv6 /64. Only after a right password may a limit key on the editor. One message for every limit.
- A new login code replaces only the code of the same browser (`session_hash`); codes of other browsers keep working.
- Secrets (login codes, link tokens, TOTP secrets) are stored hashed (login codes as an HMAC with the app key) or encrypted and only travel in memory; events and notifications that carry them are handled synchronously and never queued.

## Http

- Controllers stay as empty as possible: a FormRequest in `src/Http/Requests/<Context>/` (final, suffix `Request`, extends `LauncherRequest`) validates, holds the translated messages and turns the input into context Data with `toData()`; the controller runs one Action and returns a Response class from `src/Http/Responses/`. A refusal of an Action becomes a field error through `$request->reject($field, $error)`, which goes back to `getRedirectUrl()`, so a card keeps its fragment. The editor goes along as `LauncherRequest::editorId()`.
- CMS screens use plain HTML forms (`@csrf`, `@method`), no JSON, except the edit shell, the media library and the page tree (a post would reload the frame, stop uploads or take the focus). A success redirects through a Response class (`PageRedirect`, …) with a flash notice, or back at the fragment of its card, which says once what happened.
- A screen never refuses its address: what its request does not know it leaves out. Filters, searches and rounds live in the address only.
- A script never decides: rules, addresses, texts and plurals come from the server (`data-config` JSON, `<template>`s); a script only mirrors a limit or pattern it is handed.
- Moments are read and shown in `app.timezone` through `Day`. Absolute addresses come from `app.url` (`Site::url()`, `Site::absolute()`), never from the Host of the request.
- Listeners and notifications run synchronously and are never queued; work after the answer uses `defer(..., always: true)` (the provider prepends `InvokeDeferredCallbacks` to a kernel that lacks it). Every mail of the CMS sends from `Support\MailFrom` with the partials `mail/partials/brand` and `mail/partials/footer`; the workbench shows them at `werkbank/mail/*`.
- Http middleware the host must get without configuration is appended to the kernel's `web` group via `callAfterResolving(Kernel)`, never pushed onto the router.

## Launcher, shell and theme

- The launcher (`resources/launcher/`: Blade under `made-cms-package-launcher`, css, js, fonts) is never published; its static assets are served by a whitelisted controller in a route group without middleware. Its visibility is UI only, never authorisation.
- CMS pages render in the shell (`resources/launcher/cms/`, `Http\Cms\Shell`, one Response class per page) with `cms.css` and `cms.js`: plain documents without a shadow root, sent `no-store`, `DENY` and `noindex`. Every screen has `#made-cms-titel` (`tabindex="-1"`).
- Hosts may run a strict CSP: no `style` attributes in markup (an svg fill is an attribute), no `blob:` addresses, stylesheets with the nonce.
- The theme (`Access\Enums\Theme`, `null` is Systeem) is written only by `ChooseTheme`; `DecideTheme` is the one rule for the theme a page shows and `Http\Launcher\Appearance::of()` the one look, written by the server into every document. The site itself, also in the frame of the edit shell, never follows the theme.
- A dark rule lives only in `cms-dark.css` or `launcher-dark.css`, loaded right after its stylesheet with the `media` of `Appearance`; never `prefers-color-scheme` or `[data-theme]` in `cms.css` or `launcher.css` (`tests/Unit/Launcher/DarkStylesTest.php`). A dark rule wins only on equal specificity. Every document that loads a stylesheet loads its dark file too.
- The account menu is one partial (`partials/account-menu.blade.php`) in the shell, the edit shell and the launcher on the site, a `details` that works without a script; what it says of an editor is `Visitor::profile()`, also the profile in the JSON of the launcher.
- `.sr-only` wins with `!important`. An svg element has no `hidden` property: use `toggleAttribute('hidden', …)`.
- A component that is not on a screen yet gets a page in the workbench (`workbench/routes/web.php`, above `Route::madeCms()`), where its browser test runs.

## Wat is er nieuw and the update mail

- The notes for editors live per version in `lang/{nl,en}/releases.php`, every item under a key of its own and never a list (a host's copy merges with `array_replace_recursive`); `tests/Unit/Docs/ReleaseNotesDocumentTest.php` checks that every released version has notes with its date.
- `Support\InstalledPackage` and `Support\ReleaseNotes` are singletons of the provider (tests: `runningPackage()`, `useReleaseNotes()`). `FindRunningVersion` is the one rule for the version that counts; never compare with the installed version yourself.
- `NoteSiteVersion` stores when this site first ran a version (`cms_site_versions`); only the insert that made the row dispatches `SiteVersionNoted`, so servers at once send one mail. `made-cms:note-version` runs every five minutes. A test that counts the queries of a screen calls `noteRunningVersion()` first.
- `DescribeWhatsNew` is the one rule for what is news to an editor (`cms_editors.whats_new_seen`, `null` counts as `SEEN_BEFORE`; a version that only fixes is never news). Only `MarkWhatsNewSeen` writes it and never lowers it; `CreateEditor` starts at the running version. Opening the page or the panel is reading it.
- `Http\Cms\ReleaseNoteCards` is the one place that turns `WhatsNew` into what the page, the panel, the card on Start and the line in the edit bar show; whether an item links is decided per editor from `ListScreens`, never in the notes.
- `ListUpdateMails` is the one rule for who gets the mail after an update (production, `mail.updates`, a version from a tag, every `Role::Owner` whatever the domain of their address, while `DescribeWhatsNew` gives that version with news no mail told before: the news of that version, or of a version the site never ran, because a version it ran had its mail then). `MailSiteUpdate` sends after the answer, each mail inside `rescue()`.

## Strips and page types

- A site defines strip types in `app/Cms/Strips` (extending `StripType`) with a fixed `key()` that is stored with the content, never derived from the class name, and page types in `app/Cms/PageTypes` (extending `PageType`: `key()` is `cms_pages.type`, `strips()`, `defaults()`). `StripTypes` and `PageTypes` are singleton catalogues that check every definition when built; a broken definition is a developer error and throws. A page without a type is an ordinary page (`null`).
- Definitions only describe: `StripType` and the immutable fields in `Content\Strips\Fields` (`final`, every setter returns a copy) derive rules, labels, defaults, stored and rendered values and summaries, but never write, dispatch events or use facades. Actions check strip content only through `CheckStripValues`.
- The order of the catalogue (`all()`) is its one rule: the categories of `strips.categories` in that order, the others by name, the types without one last, then by label. `preview()` is a file in the public folder; Http makes it `{url, width, height}` (`StripPreview::of()`).
- `ListAllowedStripTypes` is the one place for which types an editor can add; only adding is limited (changing the type of a page keeps every strip). A new strip is made only by `MakeStrip`, a copy only by `CopyStrip`.
- A field has a stored form (`normalize()`) and a rendered form (`render()`). A stored value is read in its current form (`$type->normalize()`) before it is checked again or compared, so a value a former field type stored never stops a publication; values an editor sends are checked as they come.
- A heading is a `Heading` field (`{text, tag}`); the site prints the tag from the value and styles it by class, never by tag. Only an editor who opens `Screen::MetaTags` chooses levels: Http hands `chooseLevels` to `UpdateStrip`/`RestoreStrip`, which otherwise keep the stored level (`StripType::keepLevels()`).
- Emphasis is `*…*` (`Content\Strips\Emphasis::PATTERN`, the same pattern in `edit.js`, `panel.js` and the README); the value keeps the asterisks, the view decides the `<em>`.
- Rendering trusts no stored value: `RichText::render()` cleans the HTML again as its last step (`RichTextParser`), and `Link::rendered()` only gives an address `LinkTarget` accepts.
- A field never looks up a file or a link while rendering: `RenderStrips` and `DescribeStrip` read them once (`FindMedia`, `FindLinks`) and hand them to `render()`. `Field::places()` says which files a value holds, `StripType::linkPlaces()` where its links are.
- A new field type adds its `type()` and `details()` for `describe()`, a `<template data-field="…">` in `cms/edit.blade.php` and its control in `panel.js`; one that holds files overrides `places()`.
- Visitors get strips only through `RenderStrips::run($page)` (published, or the working copy in the edit mode; visible, in order, catalogue types, `{id, type, ...fields}`); never hand `$page->strips` to a view or prop. Which strips a visitor sees is `ListShownStrips`.
- Blade components for the site live in `Http\Components` under the namespace `made-cms`. A strip view sets `data-cms-strip` (required) and `data-cms-field`/`data-cms-items` (optional); the package only promises the id.

## Pages: draft, publishing, versions

- A page holds its published strips in `cms_pages.strips` and a nullable draft in `draft_strips` (`{id, type, visible, values}`, `PageStrips`). A strip whose type left the catalogue keeps its data.
- Every change of the draft (the strip Actions, publishing, discarding, restoring a version, planning a publication) runs through `ChangeDraft`: in a transaction it reads the page again with its row locked, makes every link a destination (`ResolveLinks`), saves, and runs `SyncMediaUsage` and `SyncLinkUsage` when the strips changed. Never read the working copy for a write or write `draft_strips` outside its closure; only `RebuildLinks` and `ReplaceLinkDestination` lock the row themselves.
- `CompareDraft` is the only place that says what a draft changes (each strip once, values in stored form, without key order or item ids). `ChangeDraft` drops a draft without changes, so `draft_strips !== null` means there is something to publish (`[]` of a page with strips is a change). Only `DropUnchangedDraft` writes `draft_started_at`.
- `PutDraftLive` is the one step that publishes, only inside `ChangeDraft`: it checks every strip before anything is written (`PublicationRefused`, a `ValidationException` keyed `strips.<id>.<path>`), records the version and takes the plan along.
- Every publication is a version (`cms_page_versions`, written only by `RecordPageVersion`): the strips that went live, a number per page, `published_by` and what changed as facts (`VersionChanges`), never a sentence. The name, address, type, meta, visibility and share image are saved at once, outside the draft and the versions. `RestorePageVersion` puts a version back as the draft unchecked; publishing checks it. A version holds no media usages, and `made-cms:prune` keeps `pages.keep_versions`.
- `cms_pages.publish_at` is the plan of the page, not of one draft; only `SchedulePublication`, `CancelScheduledPublication`, `PutDraftLive`, `PublishScheduledPage`, `DiscardDraft` and `DeletePage` write it. `made-cms:publish-scheduled` (every minute) publishes each due page in a transaction of its own with its row locked, so overlapping runs need no lock; a draft a strip stops loses its plan, gets `publish_failed_at` and is never tried again by itself.
- `cms_pages.updated_by` is who changed a page last: every Action that writes a page takes the editor id and `NotePageEditor` stamps it right before a save that writes (`null` without an editor). `RenumberPages`, `RewritePagePaths`, `DeletePage` and `ReplaceLinkDestination` leave it; only `CreatePage` and `DuplicatePage` write `created_by`.

## Pages: addresses, tree, redirects

- Every address of the site is a row in `cms_routes` (`Content\Models\Route`: a unique, normalised `path` through `PagePath`, a polymorphic `routable`, `cms_page` or `cms_redirect`); never store a path on a content table. An address is never a page and a redirect at once, and a page wins it from a redirect (`RemoveRedirectsAt`).
- Pages form a tree (`parent_id`, `position`, `in_menu`); only `CreatePage`, `DuplicatePage`, `UpdatePage`, `MovePage`, `DeletePage` and `RestorePage` change it, and `RewritePagePaths` is the one place an address of a page changes (it works out every address below before it writes one). The home page (`/`) keeps its address, stays at the top and is never deleted or hidden.
- An address holds at most `PagePath::MAX_LENGTH` (255) characters, a slug `PageSlug::MAX_LENGTH` (120). `PagePath::fromString()` refuses control characters and bytes that are no UTF-8, which `ResolvePage` answers with 404 before any lookup.
- An Action that writes an address checks it inside its transaction (`RouteBuilder::ofPages()`); a refusal of the unique index is `PagePathTaken` too, caught outside the transaction. `CheckPageParent` reads the parent and every page above it again with their rows locked.
- `DuplicatePage` is the one way to copy a page: a draft right after it, its strips through `CopyStrip`, never the pages under it, only `PageDuplicated`.
- A published page that gets another address leaves a permanent redirect there, and so does every published page under it (only `RewritePagePaths`, origin `moved`). Deleting is a soft delete that frees the route: `DeletePage::run($page, $destinationId, $editorId)` sends its visitors to a published page (a redirect with origin `deleted`, its links through `ReplaceLinkDestination`); `DescribePageRemoval` says what removing asks, and `made-cms:prune` removes it after `pages.keep_deleted_days`.
- The menu of the site comes only from `ListMenuPages` (`PageTree::siteMenu()`); `inMenuOrder()` is order only, never a filter. `cms_pages.hidden` is written only by `SetPageVisibility`: the page opens at its address but leaves the menu and the sitemap and gets noindex. `PageState::of()` is the one word of a page, `PageFilter::matches()` the filters, `OpenPagesOverview` counts and searches, `PageTree::menuPlaceOf()` the place in the menu.
- The page tree (`pages.js`) moves a page with one `PUT …/position` (`MovePage`) and then swaps in the server's markup (`data-swap`), never optimistic; its places live once in `place()`, and the depth limit (`PagesResponse::TREE_DEPTH`) is UI only. A searched or filtered tree never moves a page.
- `Route::madeCms($responder)` registers a nameless catch-all whose `ResolvePage` runs `FindPublishedPage` and only without a page `FindRedirect`, plus `sitemap.xml` and, at the root, `robots.txt` unless the site claims that address (`SiteRoutes::claimed()`). The route groups are read from the routes each time (`SiteRoutes::prefixes()`, `SitePrefixes`), never kept at registration.
- The edit mode is `?made-cms=edit` plus an editor who opens `Screen::Pages`: `ResolvePage` uses `FindPage`, switches the scoped `EditMode` on (off in `terminate()`, never in `handle()`) and sends `no-store`, `SAMEORIGIN` and `noindex`. Anyone else gets the visitor's answer: a draft stays 404, never 403. `?made-cms=preview` is the same mode outside the frame, so frame-only behaviour belongs in `edit.js`.
- A redirect (`cms_redirects`) goes to a destination of Links, so a redirect to a page follows the page. `CheckRedirect` is the one check (an end with a permanent redirect becomes its end at once, so no chain; no loop), `TraceRedirect` follows chains and only reads, `RedirectStanding::of()` is the one standing, `FindRedirect` decides whether one works at an address. Only `CreateRedirect`, `UpdateRedirect`, `ExtendRedirect`, `MakeRedirectPermanent`, `FlattenRedirect`, `DeleteRedirect`, `RemoveRedirectsAt` and `ReplaceLinkDestination` write one. A temporary redirect past its last day stays until an editor chooses.
- How much a dead door weighs is only `RateNotFoundPath` (its `since()` the one window), a proposed destination only `SuggestRedirectTarget`, forwarding only `ForwardNotFoundPath`.

## Links

- A link goes to a destination stored once in `cms_links` by its `target_key`; only `ResolveLink` writes one (`insertOrIgnore`, then a read). `LinkTarget::from()` is the one place that reads and normalises a destination; an address of the site that is exactly a page becomes that page. `page_id` is `nullOnDelete`: the destination stays, as broken.
- A `Link` field stores `{"link": id}` with `new_tab` and `rel` only where the place differs from its destination. `ResolveLinks` makes every link a destination (inside `ChangeDraft`), `ExpandLinks` gives them back as the panel sends them, so the panel never sees a destination id.
- Only `SyncLinkUsage` writes `cms_link_usages`, only the difference; `made-cms:links` (`RebuildLinks`) builds it again and a second run changes nothing.
- `LinkStanding::of()` is the one rule whether a visitor reaches a destination (`isBroken()`), `LinkScope::of()` where it takes a visitor. Only `RecordLinkCheck` writes what a check found (an address on another site breaks after `FAILURES_TO_BREAK` failures in a row). `CheckLinks` is the nightly round (`made-cms:links:check`, in the command, no queue) through `Support\HttpProbe`, never `localhost` or a private network unless it is the site itself.
- `ReplaceLinkDestination` is the one way to send every place of a destination to another (both versions of every page, in the bin too, and the redirects to it), without publishing. What points at a page is `ListPageReferences`, at several destinations `ListLinkReferences`, the links of a page `DescribePageLinks`.

## Findability

- How Google sees a page (`meta_title`, `meta_description`, `in_sitemap`, `indexable`) lives on `cms_pages` outside the draft, written only by `UpdatePageMeta`. `MeasureMeta` and `MeasurePageMeta` are the one measure (60 and 155 characters), `MakeFallbackTitle` the title without one of its own, `MakeGoogleTitle` the title Google gets, `NotShownInGoogle::of()` whether Google shows a page, `DescribePageMeta` what the site prints (`<x-made-cms::meta>`, the canonical absolute from `app.url` with the prefix of its route group through `ServedAddress`).
- What a page asks for attention is worked out when asked, never stored: `ListPageAttention` for one page, `ListAttentionByPage` for a list (everything loaded once, no query per page). A point is an `AttentionSource` in `Content\Attention` (`final readonly`, reads only, listed in the provider) that knows the other pages only through `AttentionContext`. Where an action leads is `Http\Cms\AttentionActions`, without a link when the editor lacks the screen.
- Proposals (a description, an alt text, a redirect destination) come only from their `Suggest*` Action and its sources in `Content\Suggestions` (`final readonly`, read only, listed in the provider); an AI joins as a source of its own (#98).
- Every overview reads one Action (`OpenMetaOverview`, `OpenAltOverview`, `OpenSitemapOverview`, `OpenRedirectsOverview`). A round of work lives in the address; saving is a plain form that goes on to the next point at `#made-cms-afwerken` (`MetaRedirect`, `AltRedirect`, …), where the panel says once what it saved, never the notice at the top of the shell.
- `MeasureAltText` is the one standing of an alt text ("only the file name" counts on Alt-teksten only). A decorative image (`decorative`, `alt` null) is set only by `MarkImageDecorative` and lifted by `UpdateAltText` or `UnmarkImageDecorative`; `MediaBuilder::withoutAlt()` is the one rule of "without an alt text". Where another screen sends an editor to fill one in is `Http\Cms\MissingAltLinks`.
- Only `BuildSitemap` builds a sitemap (per prefix, from `SitemapSources`; it stores nothing when nothing changed, so `Last-Modified` moves only with the content). `RebuildSitemaps` follows the page events that change it under one `defer()` name; a new such event joins its list in the provider, and an Action whose screen reads the sitemap right after builds it at once. `SitemapStanding::of()` is the one rule whether a page is in it.
- robots.txt is `MakeRobotsTxt` and never fails (Google stops crawling on an error). Its rules (Disallow only) come from config and `cms_robots_rules`, both only through `ListRobotsRules`; only `AddRobotsRule` and `RemoveRobotsRule` write them, with the guard rails of `FindRobotsRuleConflicts`. A page Google may not show gets noindex, never a Disallow.
- Traffic is counted only by `RecordAddressHit`: counts per address, day, outcome and source, never an ip address, user agent, cookie or the moment of a single visit (`CreateCmsAddressHitsTableTest`), and nothing for an editor in the edit mode or the preview or for the link check of the site itself. `DetermineVisitSource` is the one rule for where a visit came from; a referrer is kept only when it is an address of the site. Http counts through `Http\Routing\AddressHits` after the answer; counts are read only through the scopes of `AddressHitBuilder`, dead doors through `NotFoundPathBuilder::listed()`. `made-cms:prune` drops counts before `address_hits.keep_days`.

## Media

- Media belongs to `Content` (`Media`, `MediaFolder` one level deep). A strip stores the id of a file, so a file changes everywhere it is used; its alt text belongs to the file.
- Files reach the media disk only through Content Actions, through `Storage` and never `fopen` (`tests/Arch/WritingTest.php`); `CheckMediaDisk` runs when the library is first used, never while the app boots. `UploadMedia` takes a local path and a name, never an `UploadedFile`; `CheckUploadedMedia` reads the type from the contents (`finfo`) and an svg is kept only when it does nothing but draw (`CheckSvg`). `DescribeUploadLimits` is the one place for what the library takes; a limit of php or the server is `media.errors.server_limit`, never the library's.
- Every file has a folder `media/{ulid}` that holds every version: the scaled photo, its private original (`original-{40 random}`), its thumbnail (`MakeThumbnail`, from the photo the site shows) and its narrower sizes (`MakeImageVariants`, `WriteImageVariants`). Every write takes its options from `MediaFileRole::writeOptions()`, never the visibility of the disk: the original private, everything a visitor opens public with an immutable cache header. Never write other bytes at an address a visitor opened: a crop, a new name and a new version write at a new address.
- A former file leaves the disk only through `RemoveReplacedMediaFiles` or `RemoveMediaVersionFiles` from `DB::afterCommit`, which keep every file the row holds by then; never delete a former path directly and never catch around `DB::transaction()` to remove files.
- A file has one version that waits to be put back (`cms_media.previous`, private as a whole); `ReplaceMedia` takes only a file of the same `MediaKind`, `RestoreMediaVersion` swaps the two. `DeleteMedia` deletes only what no page uses; there is no bin for media.
- A photo is cropped only by `CropImage`, always from its original (`CropArea::onOriginal()` is the one mapping back); the focal point is 0 to 1 of the photo that comes out, and only the focal point changing writes no file. The original never gets an address (`MakeOriginalPreview`, `no-store`; downloading streams it through the app).
- Only `SyncMediaUsage` writes `cms_media_usages` (from `ChangeDraft`, `ReplaceLinkDestination`, `SetPageShareImage`, `RebuildMediaUsage`); package code that writes `strips`, `draft_strips` or `share_image_id` elsewhere runs it in the same transaction. A file is in use while any row points at it, in any version, also of a hidden strip or of a deleted page until it is pruned. A place is named from the catalogue when shown (`ListMediaPlaces`), never stored; the files of a page come only from `ListPageMedia`.
- The url of a file comes only from `FindMedia`; nothing a visitor or the panel gets holds `path`, `original_path` or `thumb_path`. The CMS shows a file small through `thumb`, never `url`; a strip renders the photo, never the thumbnail. The lasting link of a file is `Support\MediaLink::url()` (`made-cms/file/{ulid}/{name}`, it follows every version).
- An `Image` field stores the id of a file and renders `{url, alt, width, height, focal, variants, srcset}` (`srcset` only by `MediaFile::srcset()`); a `File` field renders the lasting link as its `url`. Neither has a `default()`; a file that is gone renders `null` and `rules()` refuses it (`MediaChoice`).
- The share image of a page lies outside the draft: only `SetPageShareImage` writes it (`ShareImageRefusal::of()`), `DescribeShareImage` says which image a link shows and never throws, `MeasureShareImage` gives its warnings.
- A file is shown to the CMS through `Http\Cms\MediaDetails`; addresses of the library from another screen come from `Http\Cms\MediaLinks`. Uploading, an alt text and the list of the picker open for `Screen::Pages` or `Screen::Media`; managing the library (moving, folders, downloading, deleting) only for `Screen::Media`. Folders change only through `CreateMediaFolder`, `RenameMediaFolder` and `DeleteMediaFolder` (only an empty one).

## Edit shell

- The edit shell (`made-cms/pages/{page}/edit`) frames the site in the edit mode. `edit.js` (the frame), `panel.js` (the side panel), `structure.js` (the opbouw), `headings.js` (Koppen) and `bar.js` (the bar) talk only through `made-cms:*` events on `[data-edit-shell]`, each with slots under a prefix of its own (`bar-*`, `head-*`, `structure-*`, …), because the panel takes the first `[data-slot]` of the shell.
- The panel builds its controls from `StripType::describe()` (`DescribeStrip`) and saves with fetch and JSON: always every field to `UpdateStrip`, the visibility to `SetStripVisibility`; a refusal is the 422 of the Action, keyed by field path. Undo is session state of the panel and the opbouw; there is no undo on the server.
- The only change `edit.js` makes to the site is patching `[data-cms-field]`: the single text node (`nodeValue`), an `href`, the HTML of rich text or an `<img>` outside a `<picture>`, never `textContent`, `innerHTML` of a text or the element itself, so React and Vue keep it. What it cannot patch marks the strip stale, and its save reloads the frame at the place of the editor (`reloadFrame()`).
- The opbouw lists every strip of the working copy in stored order (`ListEditableStrips`, hidden strips and unknown types too), so its place is the position the strip Actions take. A strip in a list is summed up by `StripType::summary()`. Which fields are a heading comes from the server (`StripType::headings()`); the headings themselves only from the frame.
- Before publishing, discarding, removing a strip or leaving, the bar and the opbouw wait for the panel (`made-cms:flush`). `flush()` never drops anything silently: it stores a typed alt text, tries an unreachable save again and reports what it could not store. Where an editor lands is `DecideEditExit`; leaving never publishes by itself.

## Upload field, picker and library

- There is one upload field, the same in the library, the picker and the edit shell: the partial `cms/partials/upload.blade.php` with `UploadField` (`make`, `image`, `images`, `file`, `replace`) and `upload.js`, which starts every `[data-upload]` itself, also one added later. It sends one file per request. Never build a second upload control.
- A host talks to a field only through events on it (`made-cms:upload-choose`, `-take`, `-folder`, `-target`, `-stop`, `-finish`; the field tells `made-cms:upload`, `-uploaded`, `-closed`) and never reaches into its rows. A host that leaves a field finishes it first with `made-cms:upload-finish`: never leave a field in "done" behind a closed dialog.
- The list of the library is one for the picker and the library (`cms/partials/media-browser.blade.php`, `media.js`, its templates in the partial, never a second markup). Files move only through `move()` of the list; the side column (`library.js`) stores a typed alt text before another file is chosen (`made-cms:media-choosing` with `wait()`).
- The picker and the crop step are native `<dialog>`s with `showModal()` inside `[data-edit-shell]`, opened with `made-cms:pick` and `made-cms:crop` on the dialog; a host never reaches into them. The crop step draws on a `<canvas>` from `createImageBitmap()`.
- The library confirms inline, never with `confirm()` or `prompt()`, and a message stays until it is closed or replaced, never on a timer.

## Scan

- The scan endpoints (`made-cms/scan/*`) open only for an admin at `APP_ENV=local` (`EnsureScanAccess`, `CheckScanAccess`); the scan has no `Screen` case.
- `Content\Scan` reads markup only (`Dom\HTMLDocument`, never computed styles), is deterministic and never writes (`tests/Arch/ScanTest.php`). `CombinePageScans` is the only place for what needs every instance, `ScanResult` the one form later steps build on (`docs/scanresultaat.md` changes with it, `ScanResultDocumentTest`), `ScannedStripType` the one mapping to the field API.
- The level of a heading and an `<em>` in it are content to the scan, never structure. Scan selectors are steps `tag` / `tag:nth-of-type(n)` joined by ` > ` from the strip root (PHP's DOM has no `:scope`).
- `GenerateStripTypes` is the only code that writes files into the site (`tests/Arch/WritingTest.php`): only at `APP_ENV=local`, with `fopen` mode `x`, never overwriting.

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

- `package-architecture`: use when adding Actions, Models, Builders, Data, Events, Enums or Exceptions to a context, or when adding a new context.
- `package-scaffold`: use when adding package capabilities or wiring them through the service provider, including commands, migrations, routes, config, views, translations, assets, middleware, publish tags, workbench files, and console-only behavior.
- `package-testing`: use when adding or changing package tests with Pest 4/5 and Orchestra Testbench.
- `package-release`: use when preparing changelog, release notes, tags, or GitHub release workflow changes.
- `package-compatibility`: use when reviewing code, dependencies, or CI against the PHP and Laravel support matrix.
- `package-generate-skill`: use when updating the bundled Boost skill from the package implementation, README, and examples.
