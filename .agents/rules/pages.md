---
paths:
  - "**/*Page*"
  - "**/*Draft*"
  - "**/*Publish*"
  - "**/*Publication*"
  - "**/*Schedul*"
  - "**/*Route*"
  - "**/*Redirect*"
  - "**/*NotFound*"
  - "**/*EditMode*"
  - "resources/launcher/pages.js"
  - "resources/launcher/cms/pages/**"
  - "resources/launcher/cms/redirects/**"
  - "lang/*/pages.php"
  - "lang/*/redirects.php"
---
# Pages

Rules for drafts, publishing and versions, and for addresses, the tree, serving pages and redirects.

## Draft, publishing, versions

- A page holds its published strips in `cms_pages.strips` and a nullable draft in `draft_strips` (`{id, type, visible, values}`, `PageStrips`). A strip whose type left the catalogue keeps its data.
- Every change of the draft (the strip Actions, publishing, discarding, restoring a version, planning a publication) runs through `ChangeDraft`: in a transaction it reads the page again with its row locked, makes every link a destination (`ResolveLinks`), saves, and runs `SyncMediaUsage` and `SyncLinkUsage` when the strips changed. Never read the working copy for a write or write `draft_strips` outside its closure; only `RebuildLinks` and `ReplaceLinkDestination` lock the row themselves.
- `CompareDraft` is the only place that says what a draft changes (each strip once, values in stored form, without key order or item ids). `ChangeDraft` drops a draft without changes, so `draft_strips !== null` means there is something to publish (`[]` of a page with strips is a change). Only `DropUnchangedDraft` writes `draft_started_at`.
- `PutDraftLive` is the one step that publishes, only inside `ChangeDraft`: it checks every strip before anything is written (`PublicationRefused`, a `ValidationException` keyed `strips.<id>.<path>`), records the version and takes the plan along.
- Every publication is a version (`cms_page_versions`, written only by `RecordPageVersion`): the strips that went live, a number per page, `published_by` and what changed as facts (`VersionChanges`), never a sentence. The name, address, type, meta, visibility and share image are saved at once, outside the draft and the versions. `RestorePageVersion` puts a version back as the draft unchecked; publishing checks it. A version holds no media usages, and `made-cms:prune` keeps `pages.keep_versions`.
- `cms_pages.publish_at` is the plan of the page, not of one draft; only `SchedulePublication`, `CancelScheduledPublication`, `PutDraftLive`, `PublishScheduledPage`, `DiscardDraft` and `DeletePage` write it. `made-cms:publish-scheduled` (every minute) publishes each due page in a transaction of its own with its row locked, so overlapping runs need no lock; a draft a strip stops loses its plan, gets `publish_failed_at` and is never tried again by itself.
- `cms_pages.updated_by` is who changed a page last: every Action that writes a page takes the editor id and `NotePageEditor` stamps it right before a save that writes (`null` without an editor). `RenumberPages`, `RewritePagePaths`, `DeletePage` and `ReplaceLinkDestination` leave it; only `CreatePage` and `DuplicatePage` write `created_by`.

## Addresses, tree, redirects

- Every address of the site is a row in `cms_routes` (`Content\Models\Route`: a unique, normalised `path` through `PagePath`, a polymorphic `routable`, `cms_page` or `cms_redirect`); never store a path on a content table. An address is never a page and a redirect at once, and a page wins it from a redirect (`RemoveRedirectsAt`).
- Pages form a tree (`parent_id`, `position`, `in_menu`); only `CreatePage`, `DuplicatePage`, `UpdatePage`, `MovePage`, `DeletePage` and `RestorePage` change it, and `RewritePagePaths` is the one place an address of a page changes (it works out every address below before it writes one). The home page (`/`) keeps its address, stays at the top and is never deleted or hidden.
- An address holds at most `PagePath::MAX_LENGTH` (255) characters, a slug `PageSlug::MAX_LENGTH` (120). `PagePath::fromString()` refuses control characters and bytes that are no UTF-8, which `ResolvePage` answers with 404 before any lookup.
- An Action that writes an address checks it inside its transaction (`RouteBuilder::ofPages()`); a refusal of the unique index is `PagePathTaken` too, caught outside the transaction. `CheckPageParent` reads the parent and every page above it again with their rows locked.
- `DuplicatePage` is the one way to copy a page: a draft right after it, its strips through `CopyStrip`, never the pages under it, only `PageDuplicated`.
- A published page that gets another address leaves a permanent redirect there, and so does every published page under it (only `RewritePagePaths`, origin `moved`). Deleting is a soft delete that frees the route: `DeletePage::run($page, $destinationId, $editorId)` sends its visitors to a published page (a redirect with origin `deleted`, its links through `ReplaceLinkDestination`); `DescribePageRemoval` says what removing asks, and `made-cms:prune` removes it after `pages.keep_deleted_days`.
- A menu of the site comes only from `ListMenuPages` (the main menu `PageTree::siteMenu()`, another menu one level in its own order, `PageTree::listed()`); `inMenuOrder()` is order only, never a filter. `cms_pages.hidden` is written only by `SetPageVisibility`: the page opens at its address but leaves every menu and the sitemap and gets noindex. `PageState::of()` is the one word of a page, `PageFilter::matches()` the filters, `OpenPagesOverview` counts and searches, `PageTree::menuPlaceOf()` the place in the main menu and `PageTree::placeInMenu()` the place in another.
- `Content\Menus\Menus` (built from `made-cms-package.menus`) is the one place that knows the other menus of the site; `Menus::MAIN` is always there, is the tree and its switch is `cms_pages.in_menu`. Content holds keys only: Http names the main menu from `lang/` and the others by their config name. A key the site does not name throws `UnknownMenu` in a write or a read; a row of a key the site dropped stays and is passed over.
- The pages of another menu are rows in `cms_menu_items` (`menu`, `page_id`, `position`), read once through `ListOtherMenus` (only pages that are not deleted, every key the site names). Only `PutPageInMenu` (last, or right after a page), `TakePageOutOfMenu`, `MovePageInMenu` and `RenumberMenu` write them; `SyncPageMenus`, `CreatePage`, `UpdatePage`, `DuplicatePage` and `RestorePage` go through those. A draft and a hidden page keep their rows, a deleted page too until `made-cms:prune` takes them along. Locks: the page by id (`lockedForChange()`), then the rows of that menu in id order; the highest place is read inside that lock.
- The pages screen shows a block per menu (Hoofdmenu with the tree, every other menu flat, In geen menu flat without moving); a search or a filter shows only the tree. A list of another menu moves a page with one `PUT …/menus/{menu}/position` (`MovePageInMenu`) and never between lists; adding and "Uit het menu" are plain forms that go back to the block (`#made-cms-blok-{key}`) with one notice. `pages.js` keeps per block whether it is open in `localStorage` (`made-cms-pages-blocks`); every block starts open.
- The page tree (`pages.js`) moves a page with one `PUT …/position` (`MovePage`) and then swaps in the server's markup (`data-swap`), never optimistic; its places live once in `place()`, and the depth limit (`PagesResponse::TREE_DEPTH`) is UI only. A searched or filtered tree never moves a page.
- Collapsing the tree is UI only. The server draws the start (`PagesResponse::COLLAPSE_FROM`, every page counted: the rows under a page `hidden`, the arrow's `aria-expanded`); `pages.js` keeps per page id what an editor chose in `localStorage` (`made-cms-pages-open`) and a page without a choice keeps the start. The css reads the state from the arrow, never a second attribute. `range()` reaches one level below the last row that shows, so a place never goes under a hidden page: a page moved under a collapsed page goes last under it, and `move()` opens that page. A searched or filtered tree has no arrows.
- `Route::madeCms($responder)` registers a nameless catch-all whose `ResolvePage` runs `FindPublishedPage` and only without a page `FindRedirect`, plus `sitemap.xml` and, at the root, `robots.txt` unless the site claims that address (`SiteRoutes::claimed()`). The route groups are read from the routes each time (`SiteRoutes::prefixes()`, `SitePrefixes`), never kept at registration.
- The edit mode is `?made-cms=edit` plus an editor who opens `Screen::Pages`: `ResolvePage` uses `FindPage`, switches the scoped `EditMode` on (off in `terminate()`, never in `handle()`) and sends `no-store`, `SAMEORIGIN` and `noindex`. Anyone else gets the visitor's answer: a draft stays 404, never 403. `?made-cms=preview` is the same mode outside the frame, so frame-only behaviour belongs in `edit.js`.
- A redirect (`cms_redirects`) goes to a destination of Links, so a redirect to a page follows the page. `CheckRedirect` is the one check (an end with a permanent redirect becomes its end at once, so no chain; no loop), `TraceRedirect` follows chains and only reads, `RedirectStanding::of()` is the one standing, `FindRedirect` decides whether one works at an address. Only `CreateRedirect`, `UpdateRedirect`, `ExtendRedirect`, `MakeRedirectPermanent`, `FlattenRedirect`, `DeleteRedirect`, `RemoveRedirectsAt` and `ReplaceLinkDestination` write one. A temporary redirect past its last day stays until an editor chooses.
- How much a dead door weighs is only `RateNotFoundPath` (its `since()` the one window), a proposed destination only `SuggestRedirectTarget`, forwarding only `ForwardNotFoundPath`.
