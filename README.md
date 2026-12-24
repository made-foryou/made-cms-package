<div align="center">
    <h1>Made Cms Package</h1>
</div>

<p align="center">
    <a href="https://packagist.org/packages/made-foryou/made-cms-package"><img src="https://img.shields.io/packagist/v/made-foryou/made-cms-package.svg?style=flat-square" alt="Packagist"></a>
    <a href="https://packagist.org/packages/made-foryou/made-cms-package"><img src="https://img.shields.io/packagist/php-v/made-foryou/made-cms-package.svg?style=flat-square" alt="PHP from Packagist"></a>
    <a href="https://packagist.org/packages/made-foryou/made-cms-package"><img src="https://badge.laravel.cloud/badge/made-foryou/made-cms-package?style=flat" alt="Laravel versions"></a>
    <a href="https://github.com/made-foryou/made-cms-package/actions"><img alt="GitHub Workflow Status (main)" src="https://img.shields.io/github/actions/workflow/status/made-foryou/made-cms-package/tests.yml?branch=main&label=Tests&style=flat-square"></a>
    <a href="https://packagist.org/packages/made-foryou/made-cms-package"><img src="https://img.shields.io/packagist/dt/made-foryou/made-cms-package.svg?style=flat-square" alt="Total Downloads"></a>
</p>

Content management system from Made

## Requirements

- PHP 8.5 or higher with the extensions `dom` and `fileinfo`.
- Laravel 13.
- A database Laravel supports; the package is tested on MySQL 8.4, PostgreSQL 18 and SQLite.
- For uploaded photos: GD with WebP support (the default) or Imagick, and `exif` so photos from a phone come out upright.
- A `memory_limit` of at least 256 MB: with GD, scaling and cropping a phone photo of 12 MP (4032 × 3024 px) takes about 140 MB, and one of 24 MP up to about 290 MB.
- An `upload_max_filesize` and a `post_max_size` of at least `media.max_upload_kb` (25 MB by default), so PHP lets an upload through to the media library.
- A disk for the media library that gives a url: by default `public` (run `php artisan storage:link`), or an S3 disk such as DigitalOcean Spaces. See [Media](#media).

## Installation

You can install the package via Composer:

```bash
composer require made-foryou/made-cms-package
```

You may publish all of the package's resources at once:

```bash
php artisan vendor:publish --tag="made-cms-package"
```

Or, you may publish each resource individually:

### Publishing the Configuration File

```bash
php artisan vendor:publish --tag="made-cms-package-config"
```

### Publishing and Running the Migrations

```bash
php artisan vendor:publish --tag="made-cms-package-migrations"
php artisan migrate
```

Do the same after every update of the package: a change of the database comes as a new migration, so the ones you ran stay as they are and `migrate` runs only what is new. Publishing skips every migration you have already, whatever date it got when you published it; `--force` overwrites one where it is, never as a copy under a new date.

A site that already had pages before it got the table `cms_media_usages` runs `php artisan made-cms:media-usage` once after migrating, so the media library knows where its files are used (see [Where a file is used](#where-a-file-is-used)). A site that had svgs in its media library before the check read them as UTF-8 only runs `php artisan made-cms:media-svgs` once and replaces or deletes the svgs it names (see [Media](#media)). A site that already had photos before the library made thumbnails runs `php artisan made-cms:media-thumbnails` once (see [Thumbnails](#thumbnails)), and a site that had photos before the library made narrower sizes runs `php artisan made-cms:media-variants` once (see [Narrower sizes](#narrower-sizes)). A site that had links before they were destinations runs `php artisan made-cms:links` once (see [Links](#links)).

### Scheduler

The package puts its own commands in the scheduler of the site: `made-cms:publish-scheduled` every minute, which puts a planned publication live within the minute of its moment, `made-cms:note-version` every five minutes, which notes the version of the CMS the site runs (see [Mail after an update](#mail-after-an-update)), `made-cms:forms:mail` every five minutes, which mails again the submissions of forms whose mail failed (see [Submissions and their mail](#submissions-and-their-mail)), `made-cms:prune` every day, which removes deleted pages, older versions, old counts of addresses and submissions that could not be mailed in 30 days for good, and `made-cms:links:check` every night at 03:10, which checks whether the addresses the site links to still work (see [Checking links](#checking-links)). They only run when the host runs Laravel's scheduler every minute:

```bash
* * * * * cd /path-to-your-site && php artisan schedule:run >> /dev/null 2>&1
```

Without it a planned publication does not happen: the screen of the page then says so ("De geplande publicatie is niet gebeurd"). The moment an editor plans is in the timezone of the app (`app.timezone` in `config/app.php`), as every time the CMS shows.

### Publishing the Views

```bash
php artisan vendor:publish --tag="made-cms-package-views"
```

### Publishing the Translations

```bash
php artisan vendor:publish --tag="made-cms-package-lang"
```

### Publishing the Public Assets

```bash
php artisan vendor:publish --tag="made-cms-package-assets"
```

## Usage

Create an editor account. Editors are CMS accounts of their own (the `cms_editors` table): they live next to the users of your site and never mix with them. Leave the password empty for an editor who only logs in with a code from the mail:

```bash
php artisan made-cms:editor editor@example.com --name="Menno Tempelaar" --role=admin
```

Every editor has at least one role. Pass `--role` once per role, or leave it out to pick them from a list.

Or from code, for example in a seeder:

```php
use Made\CmsPackage\Access\Actions\CreateEditor;
use Made\CmsPackage\Access\Data\NewEditor;
use Made\CmsPackage\Access\Enums\Role;

CreateEditor::run(new NewEditor(email: 'editor@example.com', name: 'Menno Tempelaar', password: null, roles: [Role::Admin]));
```

Build a page from strips and publish it. Every strip action works on the draft; visitors see the published strips until the draft is published:

```php
use Made\CmsPackage\Content\Actions\AddStrip;
use Made\CmsPackage\Content\Actions\DiscardDraft;
use Made\CmsPackage\Content\Actions\MoveStrip;
use Made\CmsPackage\Content\Actions\PublishPage;
use Made\CmsPackage\Content\Actions\RemoveStrip;
use Made\CmsPackage\Content\Actions\SetStripVisibility;
use Made\CmsPackage\Content\Actions\UpdateStrip;
use Made\CmsPackage\Content\Models\Page;

$strip = AddStrip::run($page, 'hero', 0);                    // type key and position
UpdateStrip::run($page, $strip->id, ['kop' => 'Welkom']);    // only the fields you pass change
MoveStrip::run($page, $strip->id, 2);
SetStripVisibility::run($page, $strip->id, false);
RemoveStrip::run($page, $strip->id);

PublishPage::run($page);   // the draft becomes the published version
DiscardDraft::run($page);  // or: back to the published version

Page::query()->published()->get();
Page::query()->recentlyEdited()->limit(3)->get();
```

`UpdateStrip` merges the values you pass with the stored values of the strip, so a seeder or an import can change one field without repeating the others. A field you leave out keeps its value; pass `null` (or `[]` for a list) to clear it. A list replaces the stored list, in the order you pass it, but every stored item has an `id` and an item you pass with that id keeps the fields you leave out. An item without a known id is new and gets an id. The merged values are checked against the strip type as a whole and refused with a `ValidationException` keyed by field:

```php
$strip = UpdateStrip::run($page, $strip->id, ['knoppen' => [
    ['tekst' => 'Lid worden', 'gaat_naar' => ['url' => '/lid-worden']],
]]);
$button = $strip->values['knoppen'][0]['id'];

UpdateStrip::run($page, $strip->id, ['knoppen' => [
    ['id' => $button, 'tekst' => 'Word lid'],                        // keeps its link
    ['tekst' => 'Contact', 'gaat_naar' => ['url' => '/contact']],    // a new button
]]);
```

Changes to the draft made at the same time never overwrite each other: every strip action, `PublishPage` and `DiscardDraft` reads the page again in a transaction with its row locked, so the next change waits and starts from what the previous one stored. The `$page` you pass holds the stored state afterwards. On MySQL and PostgreSQL that is all; SQLite ignores the row lock, so there a change that collides with another write fails with "database is locked" instead of waiting. From Laravel 12.26 `'transaction_mode' => 'IMMEDIATE'` on the SQLite connection makes it wait.

Every write dispatches an event that your application can listen to: `EditorCreated`, `EditorRolesChanged`, `LoginCodeIssued`, `EditorLoggedIn`, `EditorLoggedOut`, `TwoFactorEnabled`, `PasskeyAdded`, `PasskeyRemoved`, `StripAdded`, `StripMoved`, `StripRemoved`, `StripUpdated`, `StripVisibilityChanged`, `DraftDiscarded`, `PagePublished` and `PageTakenOffline` (an article taken off the site). The events of the content wait for the commit of the transaction they are dispatched in, also one of your own around an action, and never reach a listener when it rolls back.

## Roles and screens

Every editor holds one or more fixed roles. A role decides which screens of the CMS the editor opens; an editor with several roles opens the screens of all of them.

| Role | Value | Screens |
|---|---|---|
| Admin | `admin` | every screen, also screens added later |
| Webmaster | `webmaster` | pages, news, media, messages, links, redirects, users and roles, forms, backups, log, domain |
| Content manager | `content-manager` | pages, news, media, messages |
| SEO specialist | `seo-specialist` | pages, meta tags, alt texts, links, redirects, sitemap, keywords |
| Owner | `owner` | pages, news, messages |

```php
use Made\CmsPackage\Access\Actions\AssignRoles;
use Made\CmsPackage\Access\Actions\CheckScreenAccess;
use Made\CmsPackage\Access\Actions\ListScreens;
use Made\CmsPackage\Access\Data\RoleAssignment;
use Made\CmsPackage\Access\Data\ScreenVisit;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Access\Models\Editor;

ListScreens::run($editor);                                      // the screens of all roles, in menu order
CheckScreenAccess::run(new ScreenVisit($editor, Screen::Redirects));
Editor::query()->withRole(Role::Admin)->get();

AssignRoles::run(new RoleAssignment(by: $admin, editor: $editor, roles: [Role::ContentManager, Role::SeoSpecialist]));
```

`AssignRoles` replaces all roles of an editor and throws `RolesRejected` when the change is not allowed:

- the editor making the change must open the users and roles screen (admins and webmasters);
- only an admin gives or takes the admin role;
- the last admin keeps the admin role;
- every editor keeps at least one role.

In the menu the screens sit in five groups, in this order: your site (pages), collections (news, media), forms (forms, messages), findability (meta tags, alt texts, links, redirects, sitemap, keywords) and management (users and roles, backups, log, domain). `Screen::group()` gives the `ScreenGroup` of a screen.

An article of a [collection](#news) belongs to the news screen: its edit shell, its edit mode and "Bewerken" on the site open for an editor who opens the news, and the pages screen does not know it.

Every screen has its own route, `/made-cms/<screen>` (named `made-cms-package.screens.<screen>`, e.g. `/made-cms/redirects`). The pages screen, the media library, the Meta-overzicht, Alt-teksten, Links, Redirects, Sitemap and Formulieren are built; the other screens show that they are coming until they are. The routes are guarded by the `EnsureScreenAccess` middleware: a guest is sent to the login page, an editor without a role for the screen gets a 403.

```php
use Made\CmsPackage\Http\Middleware\EnsureScreenAccess;

Route::get('redirects', RedirectsController::class)->middleware(EnsureScreenAccess::using(Screen::Redirects));
```

## Start page

Once logged in, editors start at `/made-cms/start` (named `made-cms-package.start`): a short note of the day, the question what they want to work on, and four blocks that are the same for every role: where you left off, what needs attention, how your site is doing and quick links. The menu behind the button in the top-left corner lists the screens of the editor's roles, grouped as above; it peeks open once and then stays as the editor left it. The page follows the theme the editor chose in the account menu: Systeem (the light or dark mode of their computer), Licht or Donker. The account menu behind their name leads to Je account at `/made-cms/account` (`made-cms-package.account`): their name, which they change there, their e-mail address, how they log in, where they set, change or remove their password and add, rename or remove their passkeys, the theme and their roles, which only an editor who manages the editors changes.

The blocks still show the static examples of the design for the editor's role (an admin or an editor with several roles gets the combined example), each marked "Voorbeeld" until it shows data of the site. They never link to a screen the editor does not open. Guests are sent to the login page.

## Mail after an update

After an update of the package the owners of the site (the role Eigenaar) get one mail about what is new, with the title, the paragraph and the new items of the notes of that version, and a button to "Wat is er nieuw" (`made-cms/whats-new`). The mail goes:

- **only for news:** a version whose notes have something new or improved; a version that only fixes sends none;
- **only for a released version:** a tag such as `v0.3.0`, never a branch such as `dev-main`;
- **only in production:** `APP_ENV=production`, so a local or a staging copy of the site never mails;
- **once:** to every owner who did not see that version yet, whatever the domain of their address, but not to the owner of a new site. Also with more than one server the mail goes once per version.

It goes right after the request or the command in which the site first runs the version: the command `made-cms:note-version` notes that every five minutes in the scheduler (see [Scheduler](#scheduler)), so the mail also goes on a site nobody opens. It goes through your mail configuration, never through the queue, from `MAIL_FROM_ADDRESS` under the name "Made CMS" (`mail.from_name`), and its links are built from `APP_URL`. Set `MADE_CMS_UPDATE_MAIL=false` to send none. Publish the views (`made-cms-package-views`) to change the mail.

Config key: `mail.updates` (default `true`, env `MADE_CMS_UPDATE_MAIL`).

## Pages screen

The pages screen at `/made-cms/pages` lists every page of the site in a block per menu: Hoofdmenu holds the whole tree in the order of the main menu, the pages under a page indented below it, and the other menus follow (see **Menus** below). A row shows the name with its address (a page under another shows its last part, `…/team`, and the whole address on hover), what still needs doing (an amber dot when it asks for attention), when it changed last and by whom ("20 okt · Menno"), its status and "Bewerken", which opens it in the edit shell. Its name opens the page in the CMS. Every editor who opens `Screen::Pages` uses it; the menu lists the same pages under "Je site".

- **How the site stands**: four cards above the list count the live pages (and how many the site shows in a menu), the pages with something to publish, the pages that ask for attention (with why) and the hidden pages, over the whole site.
- **Search and filters**: "Zoek een pagina" finds a page by a piece of its name or address, or by the name of one of its tags. The windows Status (Live, Concept, Verborgen), Menu (Hoofdmenu, every other menu, In geen menu), Soort (Gewone pagina and every page type; only on a site with page types) and Tags (every tag in use) each list their options with their number of pages over the whole site; tick more than one in a window to find the pages that answer to one of them, and fill in more windows to find the pages that answer to all. The switches "Vraagt aandacht" and "Wijzigingen in concept" (a draft, or a live page with a draft) narrow it further. The list then shows what it finds in one flat list over the whole site, "Gevonden in de hele site", in the order of the tree: each page with its whole address and the menus it is in ("in het hoofdmenu en Footermenu", "in geen menu"). Above it stand how many pages it shows ("12 van 59 pagina’s"), a chip for every choice that takes it away, and "Wis filters". That list moves nothing; the blocks come back without a search or a filter. It all lives in the address: `?q=team&status[]=live&menu[]=footer&menu[]=no_menu&type[]=no_type&tags[]=3&attention=1&changes=1` (`status` takes `live`, `draft` and `hidden`, `menu` takes `main`, the key of a menu and `no_menu`, `type` the key of a page type and `no_type`, `tags` the ids of tags); what the site does not know is left out, and an old address with `?filter=live|draft|attention|hidden` still works. Every tick shows its pages at once while its window stays open; Klaar or Escape closes it. Without a script it is one plain form. `OpenPagesOverview::run(new PageSearch(...))` gives the same overview, `ListAttentionByPage::run()` what every page asks for attention (never "Nog leeg", which only the page itself points out).

- **Menus**: after Hoofdmenu comes a block for every other menu of the site (see [The menus of the site](#the-menus-of-the-site)), a flat list in the order of that menu, and last "In geen menu": every page in no menu, with its whole address. Every block opens and closes; the browser remembers it per site. By its address a row says which other menus hold the page ("ook in Footermenu", "niet in het hoofdmenu, wel in Footermenu"). In the block of another menu, "Pagina toevoegen" chooses a page that is not in it yet and puts it last, "Uit het menu" takes a page out, and dragging or the buttons up and down change only the order of that menu, never the place of a page on the site. A page is not dragged from one block to another. A search or a filter shows one flat list instead of the blocks. `PutPageInMenu::run($page, 'footer')`, `TakePageOutOfMenu::run($page, 'footer')` and `MovePageInMenu::run($page, 'footer', position: 0)` do the same; a key the site does not name throws `UnknownMenu`.
- **Tags**: a page gets labels to find it back, such as every page of a campaign or what still needs a look. They exist in the CMS only: visitors and Google never see them. A row shows the first two and "+2" for more; a click on a tag of a row filters on it, and a click on it again takes that filter away. The plus beside them opens a window with every tag and its number of pages, the tags of the page ticked. Typing narrows the list, "Maak “…”" or Enter makes the typed name a tag, and "Klaar" saves the ticks; Escape or a click beside the window closes it without saving. "De basis" of one page holds the same list, saved with Opslaan. "Actie" and "actie" are one tag, a name holds at most 40 characters, and a tag that no page has any more is left out of every list. A copy gets the tags of the original. "Tags beheren" (`/made-cms/pages/tags`) lists every tag with its number of pages, renames one (a name another tag has puts the two together, after a confirmation) and takes one off every page. `SyncPageTags::run($page, new PageTagChoice([$tag->id], newName: 'Actie'))`, `RenameTag::run($tagId, 'Campagne')`, `MergeTags::run($fromId, $intoId)` and `DeleteTag::run($tagId)` do the same; `ListPageTags::run()` gives every tag with the pages that carry it.
- **Collapsing**: an arrow before a page hides and shows the pages under it, and "Alles uitklappen" or "Alles inklappen" above the list does it for every page at once. A collapsed page says how many pages it holds, every level counted ("12 pagina’s eronder"), and how many of those ask for attention. A site of 20 pages or more (`PagesResponse::COLLAPSE_FROM`, every page counted) starts with only the pages at the top; a smaller site starts open. The browser remembers per site what an editor opened and closed; it is not kept per account. The flat list of a search or a filter has no arrows.
- **Order and nesting**: drag a page by its grip to change the order, and to the right to hang it under the page above; a line says where it lands ("Bovenaan", "Onder Over ons"). Without a mouse, the buttons of a row (up, down, under the previous page, one level up) do the same and show on focus; a move is read out. The pages under a page move along and every address follows (`MovePage`). The tree hangs a page no deeper than three levels and puts nothing before or under the home page; "Ligt onder" on the page itself goes deeper. A page dragged or indented under a collapsed page goes last under it, and that page opens.
- **New page** (`/made-cms/pages/new`) asks one question per step: the name, from which the address follows, and the place: at the top or under another page. The last step also has a switch per menu: the main menu is on, the others are off. The page starts as an empty draft, last in every menu that is on, and opens on the site to be filled.
- **One page** (`/made-cms/pages/{page}`) changes the name, the address, the parent, the tags and the menus of the page: "In het hoofdmenu" and a switch for every other menu of the site. The pages under it move along, and their addresses follow. Each switch says the place of the page in its menu, counting only what the site shows there: a draft says where it comes once published. A menu switched on puts the page last in it.
- **How it is doing** ("Hoe hij ervoor staat"), the first card on that screen, lists what the page asks for attention, the urgent first, each with the way to what solves it: a planned publication a strip stopped or that is more than five minutes late, a draft of a published page that is open longer than `pages.stale_draft_days` (5) days (unless it is planned), a missing description, a title or a description Google cuts off, or a title in Google another page Google shows has too, naming those pages (only for a page Google shows), a photo on the page without an alt text ("Vul in bij Media", for whoever opens Media), more than one h1 in the strips visitors see, with the strips that hold them (only for a page Google shows; "Bekijk de koppen op de site" opens the overview Koppen of the edit shell for whoever chooses the level of a heading, and `/made-cms/pages/{page}/edit?view=headings` does the same), and a page that is still empty and was never published. The column "In het kort" beside the cards says it in one line. `ListPageAttention::run($page)` gives the same points; they come from small sources (`Content\Attention\AttentionSource`, `items(Page $page, AttentionContext $context)`: the context is what a source may know of the other pages and how the page does in Google (`$context->measureOf($page->id)`), worked out once), so links add their own later.
- **Duplicating** ("Dupliceren" in the head of that screen) makes a new page from this one, such as another team page: a draft "{name} (kopie)" right after it, under the same parent, at its address plus `-kopie` (numbered when that address is taken; a slug that would be too long loses the end of its own part). The copy takes the type, the meta, the visibility, the menus (right after the original in each other menu) and the share image, and the strips as an editor works on them (the draft, else the published strips) as its draft, each strip under an id of its own; a strip whose type the site no longer has stays behind. The pages under it do not come along, and duplicating the home page gives an ordinary page at the top. The screen of the copy opens with "Team (kopie) is gemaakt als kopie van Team.". `DuplicatePage::run($page, editorId: $editor->id)` does the same.
- **What is on it** ("Wat erop staat"), below the basics, lists the strips of the page as an editor works on them, each with its summary, its number of fields and "Bewerken", which opens the edit shell with that strip chosen (`/made-cms/pages/{page}/edit?strip={id}`). The column "In het kort" sums the page up: published or created when and by whom, its type, the page above it, its place in the main menu and the other menus it is in, the pages below it and its strips. `SummarizePage::run($page, ListPages::run())` gives the same facts.
- **How Google sees it**, a card of its own on that screen, changes the title and the description in Google, with counters that follow the typing and the result as Google shows it, and the switches "Staat in de sitemap" and "Mag Google hem tonen"; under the first it says when Googlebot last fetched the page, as the counts of the site know it ("Laatst door Google bekeken: 3 dagen geleden.", `FindGooglebotVisit::run($page)`). It saves on its own and holds for the site at once; see [Page meta](#page-meta) for printing it. `UpdatePageMeta` stores it, `MeasureMeta` counts a text as Google gets it (60 characters of a title, 155 of a description).
- **How a shared link shows it** ("Hoe je link gedeeld wordt"), the card below it, shows a link to the page as WhatsApp, LinkedIn and Facebook show it, with the title and the description of the card of Google, and gives the page an image of its own for it: chosen from the media library or uploaded (the crop step follows and asks its alt text), cropped or taken away. It warns about a small photo, another shape than 1200 × 630 and a missing alt text, without stopping a save, and saves on its own. The file counts as used in the media library ("Over ons › Deelafbeelding"). `SetPageShareImage` stores it; see [Page meta](#page-meta) for the tags.
- **Files on this page** ("Bestanden op deze pagina"), after the pages under it, shows the photos, documents and videos in the strips of the page as an editor works on them (the draft while there is one), small and in the order of the page; the share image has its own card. A photo without an alt text gets an amber dot, and a line says where it is filled in: in Media, where it holds everywhere the file is used. For whoever opens Media a file opens there chosen and "Open in Media" searches the library for the name of the page. "In het kort" counts them ("2 foto’s, 1 document"). `ListPageMedia::run($page)` gives the same files.
- **Links from and to this page** ("Links van en naar deze pagina"), after the files, counts the links on the page as an editor works on it (the draft while there is one): to other pages of the site, elsewhere with their domains ("2 links naar buiten · example.com, example.net") and broken with the first and why ("1 gebroken · /competitie-2024 bestaat niet meer"), each place once; an email or a phone number counts for neither. Under "Hier komen bezoekers vandaan" it names the pages that link here and the redirects to the page with how often they were used in 30 days. "Bekijk in Links" opens the page on the screen [Links](#links-screen), for whoever opens that. `DescribePageLinks::run($page)` gives the same.
- **What happened before** ("Wat er eerder gebeurde · elke publicatie is een versie"): every publication keeps the strips that went live as a version, listed newest first with what it changed ("2 stroken gewijzigd: ‘Teams’ en ‘Competitie’"), when and by whom, and "nu live" at the one visitors see. "Terugzetten" puts the strips of an older version back as the draft, so you look at them on the site and then publish; a draft that is there goes, so the card asks first. Only the strips come back: the name, the address, the meta and the rest stay as they are. A version holds no files in use, so the media library can delete a file only an older version shows. The package keeps the 20 newest versions of every page (`pages.keep_versions`, pruned by `made-cms:prune`). `ListPageVersions::run($page)` lists them, `RestorePageVersion::run($page, $version, editorId: $editor->id)` puts one back.
- **Hiding** ("Zichtbaar voor bezoekers" off in the basics, or "Verbergen" in the card "Weghalen") keeps a page for its direct link only, such as a privacy statement or the thank-you page after a form: its address still serves it, but the menu of the site leaves it out with the pages under it, Google gets noindex and the sitemap will leave it out. It holds at once, outside the draft, and "Weer tonen" undoes it. The tree calls it "Verborgen"; a page that was never published stays "Concept". The home page is never hidden. `SetPageVisibility` stores it, `PageState::of($status, $hidden)` gives the word.
- **Publishing at a moment** ("Publiceren op een moment" in "De basis"): switch it on, choose the date and time and save; the draft goes live by itself at that moment, as it is by then, checked as "Publiceren" checks it and kept as the next version in the name of the editor who planned it. "Toch nu publiceren" puts it live at once. The moment is in the timezone of the app (`app.timezone`); the field names it when that is not Europe/Amsterdam. Publishing, throwing the draft away and deleting the page take the plan along. In the edit shell "Gepland · 14 nov 09:00" takes the place of "Publiceren". A draft a strip stops stays and asks for attention, and a plan that is more than five minutes late asks for attention too: then the scheduler does not run (see [Scheduler](#scheduler)). `SchedulePublication::run($page, $at, editorId: $editor->id)` plans it, `CancelScheduledPublication::run($page)` takes it away.
- **Changing the address** of a published page (its slug or the page it lies under, also by dragging in the tree) leaves a permanent [redirect](#redirects) at the address it left, and at the addresses of the published pages under it, so visitors and search engines that know the old address come at the right place. "De basis" says so once after saving, and the hint under "Adres" names the address the page left while it sends its visitors on. A page that was never published leaves none.
- **Deleting** ("Verwijderen" in the card "Weghalen") asks where the visitors of the page go when it was published or something points at it: the published page above it (else the home page), another published page, or none. With a destination its address sends visitors there (a permanent redirect) and the links on the site and the redirects to the page go there too, at once and without publishing. A page that was never published and that nothing points at goes with one confirmation. Deleting hides the page from visitors and editors and frees its address. It stays under "Verwijderde pagina’s" for 30 days (`pages.keep_deleted_days`) and comes back with "Terugzetten", at its address; the links that went to the destination stay there. The package schedules `made-cms:prune` daily to remove older deleted pages for good (and versions past `pages.keep_versions`), so the host only needs the [scheduler](#scheduler).

The address of a page is the address of its parent plus its slug; a page at the top or under the home page gets `/` plus its slug. The home page keeps `/`, stays at the top and cannot be deleted. A page with pages under it is deleted after they are moved or deleted. An address holds at most 255 characters and a slug at most 120 once it is made (a letter such as щ or ß grows in it): a longer one is refused with a message (`PagePathTooLong`, `PageSlugTooLong`), also when a new slug or a move would make the address of a page under it too long.

The same rules are available as actions:

```php
use Made\CmsPackage\Content\Actions\CreatePage;
use Made\CmsPackage\Content\Actions\MovePage;
use Made\CmsPackage\Content\Data\NewPage;

$team = CreatePage::run(new NewPage(title: 'Team', slug: null, parentId: $about->id)); // /over-ons/team
MovePage::run($team, parentId: null, position: 0); // /team, first in the menu
```

Every Action that changes a page or its draft takes the editor who does it (`editorId` in `NewPage`, `PageChanges` and `PageMetaChanges`, else as its last argument, `editorId: $editor->id`) and notes it in `cms_pages.updated_by`, for the pages screen ("20 okt · Menno"); `CreatePage` and `DuplicatePage` also note it in `cms_pages.created_by`. Leave it out in a seeder or an import: the editor of that change is then not known.

`UpdatePage`, `SetPageVisibility`, `SetPageShareImage`, `DuplicatePage`, `RestorePageVersion`, `SchedulePublication`, `CancelScheduledPublication`, `DeletePage`, `RestorePage` and `ListPages` (the tree in menu order) complete the set; they dispatch `PageCreated`, `PageUpdated`, `PageVisibilityChanged`, `PageShareImageChanged`, `PageDuplicated` (with the copy and the original), `PageVersionRestored` (with the page and the version), `PublicationScheduled`, `ScheduledPublicationCancelled`, `PageMoved`, `PageDeleted` and `PageRestored`; a planned publication a strip stops dispatches `ScheduledPublicationFailed`. `PublishPage` keeps every publication as a version (`PageVersion`, `Page::versions()`) and refuses a draft with `PublicationRefused`, a `ValidationException` keyed by strip and field. Read the pages visitors see with `Page::query()->visible()`, the hidden ones with `->hidden()`.

### The menus of the site

Every site has a main menu, which follows the tree of the pages. Name the other menus of the site in the config, a name per key; editors fill them on the pages screen. A key is lowercase letters, digits and dashes, and `main` is the main menu:

```php
// config/made-cms-package.php
'menus' => [
    'footer' => 'Footermenu',
    'top-bar' => 'Topbalk',
],
```

Build a menu from `ListMenuPages`: only the published pages visitors see, in the order of that menu. The main menu (`ListMenuPages::run()`) holds the pages with "In het hoofdmenu" on, in the order of the pages screen, the pages under a page as its submenu; a draft, a hidden page or a page outside the menu is left out with the pages under it. Another menu (`ListMenuPages::run('footer')`) is one level: its pages at the top, without the pages under them. A deleted page never shows, and a key the config does not name throws `UnknownMenu`.

```php
use Made\CmsPackage\Content\Actions\ListMenuPages;

foreach (ListMenuPages::run()->roots as $item) { // ->roots for one level, $item->children for a submenu
    echo $item->title, ' ', $item->path?->value;
}

foreach (ListMenuPages::run('footer')->roots as $item) {
    echo $item->title, ' ', $item->path?->value;
}
```

Mark the item of the page a visitor is on with `$item->id === $page->id`; on an [article](#the-news-on-the-site) that is its overview page, `$article->overview['id']`.

A draft and a hidden page keep their place in a menu: the site shows them there once they are published or shown again. A deleted page keeps its menus too and comes back last in each when it is restored. A key you take out of the config keeps its rows in `cms_menu_items`, but nothing shows them.

`ListPages::run()->inMenu()` follows only the switch and keeps drafts: it is the tree of the CMS, not the menu of the site.

## Strip types

Editors build pages from strips: a hero, a row of cards, opening hours. The site decides which kinds of strips exist, one PHP class per strip type in `app/Cms/Strips`. The package finds every class in that folder and its sub-folders and offers them as the catalogue editors pick from.

```php
namespace App\Cms\Strips;

use App\Enums\ButtonStyle;
use Made\CmsPackage\Content\Strips\Fields\Choice;
use Made\CmsPackage\Content\Strips\Fields\Heading;
use Made\CmsPackage\Content\Strips\Fields\Image;
use Made\CmsPackage\Content\Strips\Fields\Items;
use Made\CmsPackage\Content\Strips\Fields\Link;
use Made\CmsPackage\Content\Strips\Fields\RichText;
use Made\CmsPackage\Content\Strips\Fields\Text;
use Made\CmsPackage\Content\Strips\StripType;

final class Hero extends StripType
{
    public function key(): string
    {
        return 'hero';
    }

    public function fields(): array
    {
        return [
            Text::make('label')->hint('Korte regel boven de kop.'),
            Heading::make('kop')->tag('h1')->required(),
            RichText::make('intro'),
            Image::make('foto')->label('Achtergrondfoto')->hint('Minimaal 1600 px breed.'),
            Items::make('knoppen', [
                Text::make('tekst')->required(),
                Link::make('gaat_naar')->required(),
                Choice::make('stijl', ButtonStyle::class),
            ])->min(1)->max(2),
        ];
    }
}
```

`key()` is stored with every strip, so it never changes once content uses it, also not when you rename the class. It uses lowercase letters, digits and dashes. Optionally override `label()` (the name in the catalogue, by default the class name), `description()`, `view()` (the Blade view, by default `strips.{key}`) and `with(array $values)` (extra data to render with, such as the latest news). `with()` receives the rendered values: every field, links as `{href, target, rel}`. Its keys land next to the fields and override a field with the same name, never `id` or `type`. Extra data that depends on the page the strip is on, such as a breadcrumb, comes from `withPage(array $values, Page $page)` instead (see [The page a strip is on](#the-page-a-strip-is-on)); by default it returns `with()`, so override one of the two.

| Field | Stored value | Rendered value | Notes |
|---|---|---|---|
| `Text::make('kop')` | string | string | One line, at most 255 characters. Print it escaped. With `->emphasis()` an editor marks words with asterisks; print it with `<x-made-cms::emphasis>`, see [Emphasis](#emphasis). |
| `LongText::make('intro')` | string | string | Plain text over several lines. Print it escaped, e.g. `{!! nl2br(e($strip->intro)) !!}`. |
| `RichText::make('tekst')` | HTML | HTML | Only `p`, `strong`, `em`, `ul`, `ol`, `li` and `a` (http, https, mailto, tel, relative, but not `//`). A link in it is a [destination](#links-in-rich-text) and renders with `href`, and `target` and `rel` when it has them. A heading becomes a paragraph with its words; other markup keeps its text but loses its tags; scripts, styles and embeds disappear. Cleaned when it is stored and again when it is rendered, so print it unescaped. With `->headings(['h2', 'h3'])` it takes sub-headings at those levels (see [Sub-headings in rich text](#sub-headings-in-rich-text)), with `->tables()` also `table`, `thead`, `tbody`, `tr`, `th` and `td`, in one shape (see [Tables in rich text](#tables-in-rich-text)). |
| `Link::make('gaat_naar')` | `{"link": 7}`, with `"new_tab"` and `"rel"` where the place differs from its destination | `{"href": "…", "target": "_blank" or null, "rel": "noopener nofollow" or null}` or `null` | A [destination](#links): a page of the site, which keeps working when its path changes, an address (`https://`, `/path` or `#anchor`), an email with its subject, a phone number or a document of the [media library](#media). It takes `{"page": 12}`, `{"url": "…"}` (`mailto:` and `tel:` too), `{"email": "…", "subject": "…"}`, `{"tel": "…"}` or `{"file": 5}`, which the package makes a destination when the page is saved. A page renders as its current path, `null` when it is gone or not published; a document as its lasting link, `null` when it left the library; an address the validation would refuse, e.g. from a seeder, renders as `null` too. Print it with `<x-made-cms::link>`. |
| `Button::make('knop')` | `{"text": "…", "link": {…}}` | `{"text": "…", "link": {"href": "…", "target": …, "rel": …}}` or `null` | A text and a link; `null` without a text or a link a visitor can open, so a view shows a button or nothing. |
| `Heading::make('kop')` | `{"text": "…", "tag": "h2"}` | `{"text": "…", "tag": "h2"}` or `null` | A text (as a `Text`) with its level: `h1` to `h6`, or `span` for a text that is no heading for search engines. `->tag('h1')` gives the level of the design (`h2` by default), `->tags(['h1', 'h2', 'h3'])` limits the levels to choose from (all seven by default). A text stored before the field became a `Heading`, and a level no longer in `tags()`, count as the default level. `null` without a text. `->styles(['h1', 'h2', 'h3'])` adds a style, how the heading looks, apart from its level: the value becomes `{"text", "tag", "style"}`, with `->style('h1')` as the default style (the default level otherwise); a missing style, or one no longer in `styles()`, counts as the default. `->emphasis()` as for a `Text`. See [Headings](#headings). |
| `Image::make('foto')` | the id of a file of the [media library](#media) | `{"url": "…", "alt": "…", "width": 1600, "height": 1067, "focal": {"x": 0.5, "y": 0.5}, "variants": [{"url": "…", "width": 480, "height": 320}], "srcset": "… 480w, … 1600w"}` or `null` | An image of the library, so a file changes everywhere it is used. The url comes from the media disk, never the place on the disk; `url` is the largest size, `variants` the narrower ones and `srcset` all of them for an `<img>` (`null` without narrower sizes); the alt text is the one of the file (an empty text without one); an svg has no `width` and `height`; without a focal point it is the centre. `null` without an image and when its file is gone or is no image, so the site shows its own fallback; saving or publishing the strip refuses such a file. No `default()`, also not in the default of a list: the id of a file differs per database. See [Images](#images). |
| `File::make('bestand')` | the id of a file of the [media library](#media) | `{"url": "…", "name": "…", "extension": "pdf", "kind": "document", "mime": "application/pdf", "size": 1240000, "description": "…"}` or `null` | A document or a video of the library, for a strip such as "Downloads"; `->kinds(MediaKind::Document)` (or `Video`) takes one kind, both by default. The url is the lasting link of the file, which keeps leading to it after a new version or a new name; `size` is in bytes; `description` is the alt text of the file (`null` without one). `null` without a file and when its file is gone or of a kind the field does not take; saving or publishing the strip refuses such a file. No `default()`, as for an image. See [Files](#files). |
| `Choice::make('stijl', $options)` | string | string | Options as a list, as `value => label`, or a backed enum (labels from its `label()` method when it has one). |
| `Number::make('leden')` | int | int or `null` | A whole number. `->min(0)` and `->max(500)` limit it; `->prefix('ca.')` and `->suffix('leden')` stand next to the input in the side panel and in the lists of the CMS (the site prints its own). A text stored before the field became a `Number` counts when it is exactly a whole number (`" 060 "` is 60) and is empty otherwise. See [Numbers and amounts](#numbers-and-amounts). |
| `Money::make('prijs')` | `{"cents": 185050, "currency": "EUR"}` | the same, or `null` | An amount in cents, in the currency of the field (`->currency('USD')`, `EUR` by default). The editor types it in whole units: `1850`, `1850,50` or `1850.5`; a dot between the thousands (`1.850`) is no amount. `->withoutCents()` takes whole amounts only, `->min(0)` and `->max(2500)` limit it in whole units, `->prefix()` and `->suffix('per jaar')` as for a `Number` (the prefix is `€` for euros and the code of any other currency unless you give one). A text stored before that is exactly an amount, and a whole number, count; any other value is empty. See [Numbers and amounts](#numbers-and-amounts). |
| `Items::make('knoppen', [...])` | list of items, each with an `id` | list of items, each with an `id` | Every item has the given fields; `min()`/`max()` limit the count, `required()` asks for at least one, `itemLabel('Knop')` names one item in the side panel ("Knop toevoegen", "Item" by default). One level deep. Every stored item gets a fixed `id` (a uuid) that stays the same when the list changes, so use it as the key of a list in React or Vue. Rendered, it is always a list and every item has its `id` and every field. |

Every field takes `label()` (by default the key as a sentence: `gaat_naar` becomes "Gaat naar"), `hint()`, `required()`, `default()` and `showWhen()`. Fields are immutable: each of these returns a changed copy.

The field names `id`, `type` and `visible` are reserved for the strip itself, and `id` inside an item. Every definition is checked when the catalogue is built; a mistake (an invalid or duplicate key, a reserved field, an invalid `min`/`max`, a choice without options, a field that shows for no choice above it in the same strip or item or for a value that is no option of that choice, a heading level that is no tag or a default level outside `tags()`, a heading style that is no `h1` to `h6`, an empty `styles()`, a `style()` without `styles()` or a default style outside `styles()`, a rich text with sub-headings at h1, at a level that is no heading or at no level, an image or a file with a default, a file that takes no kind or an image, a number or an amount with its minimum above its maximum or with a default an editor could not give, an amount whose currency is no code of three capitals) throws an exception that names the strip type.

Read the catalogue through `Made\CmsPackage\Content\Strips\StripTypes`: `app(StripTypes::class)->all()`, `->has('hero')` and `->find('hero')`. A strip type derives its validation rules (`rules()`, or with the values `rules($values)` for only the fields they show, in a list per item; with `attributes()` for the labels and `messages()` for Dutch and English messages of the package, which take the place of the host's `validation.*` lines), the values of a new strip (`defaults()`), the stored form of validated values (`normalize()`, which wipes a hidden field to its default), the values a visitor gets (`shown()`, every hidden field empty), the rendered values (`render($values, $media)`, every field in order, a missing one from its default, a hidden one empty, images from the files `FindMedia` found, with `with()` on top), the files of the media library the strip uses (`media()`, and by the path of their place `places()`, named by `placeLabels()`), how new values combine with stored ones (`merge()`, which `UpdateStrip` uses) and the description the side panel builds its controls from (`describe()`: the key, name and fields, each field with its `type()`, label, hint, default and what its type adds).

Config keys: `strips.path` (default `app_path('Cms/Strips')`), `strips.namespace` (default `App\Cms\Strips`) and `strips.categories` (default `[]`, the order of the categories).

### Fields that show for a choice

`showWhen()` makes variants within one strip instead of a strip type per variant: a field shows only while a `Choice` above it has one of the given values.

```php
public function fields(): array
{
    return [
        Choice::make('aantal', ['1' => 'Eén kolom', '2' => 'Twee kolommen', '3' => 'Drie kolommen'])->label('Kolommen')->default('2')->required(),
        RichText::make('kolom_1'),
        RichText::make('kolom_2')->showWhen('aantal', ['2', '3']),
        RichText::make('kolom_3')->showWhen('aantal', '3')->required(),
        Items::make('knoppen', [
            Text::make('tekst')->required(),
            Choice::make('soort', ['pagina' => 'Naar een pagina', 'bestand' => 'Een document'])->default('pagina'),
            Link::make('link')->showWhen('soort', 'pagina')->required(),
            File::make('bestand')->kinds(MediaKind::Document)->showWhen('soort', 'bestand')->required(),
        ]),
    ];
}
```

- The choice stands above the field, in the same strip or in the same item of a list: a field in an item depends on a choice in that item, a whole list may depend on a choice of the strip. A combination of two choices is not possible.
- The values are one or more options of the choice: a text, a number or a case of its enum (`showWhen('stijl', ButtonStyle::Primary)`). Without a choice, or with a value that is no option, the field is hidden. A choice that is hidden itself hides the fields that show for it.
- The side panel shows and hides the field as soon as the editor changes the choice, and the site in the frame reloads. What the editor typed in a hidden field stays in the panel while the page is open, so choosing the old value again brings it back; saving the strip wipes it, so the draft and the published page never hold a hidden value.
- A hidden field is not checked: a required field the choice hides never stops a strip from being saved or published.
- The site gets a hidden field empty, also when it has a default: `null`, and a list without items. It never counts as used either: not for the files and links of the page, the headings, the proposed description or the summary of the strip.
- A value stored before you added `showWhen()` to a field stays in the database until the strip is saved, but the site gets it empty and it counts nowhere. A seeder that stores a value for a hidden field through `UpdateStrip` sees it wiped.

### Categories and pictures in the catalogue

With many strip types the catalogue of the edit shell groups them and shows each with a picture, so an editor tells "Hero" from "Hero diensten" at a glance:

```php
final class Hero extends StripType
{
    public function category(): ?string
    {
        return 'Kop van de pagina';
    }

    public function preview(): ?string
    {
        return 'cms/strips/hero.webp';
    }

    // key(), fields(), ...
}
```

- `category()` is the name of the group as editors read it, on one line and without spaces at its edges; `null`, the default, puts the type under "Overig", last. The config `strips.categories` lists the order of the categories (`['Kop van de pagina', 'Tekst en beeld', 'Oproep']`); the categories it does not list follow by name. Without a category on any type the catalogue is one list.
- `preview()` is a path in the public folder of the site to a webp, png, jpg, gif or avif file: a screenshot of the strip as the site shows it, 1440 pixels wide (the catalogue shows it about 350 pixels wide, so it stays sharp on any screen). The catalogue shows it above the name in its own shape up to 12:5; a taller strip is cut off at the bottom, its top stays in view. The CMS reads the size of the file, so the catalogue keeps its place while the picture loads, and its address carries the moment of the file, so a new screenshot shows at once. A file that is missing or does not load shows the type as a card without a picture; it never breaks the shell. The picture is a sign to recognise the type by: its name, number of fields and explanation are the text of the choice, for a screen reader too.

The catalogue refuses an empty category, one on more than one line or with spaces at its edges, and a picture that is no such path (from the root, at an address, with `..` or a backslash, an svg); it does not check that the file is there.

## Page types

A site can define kinds of pages, such as a team page: which strip types an editor can add to it, and which strips a new page of that kind starts with. One PHP class per page type in `app/Cms/PageTypes`; the package finds every class in that folder and its sub-folders, like the strip types.

```php
namespace App\Cms\PageTypes;

use Made\CmsPackage\Content\PageTypes\PageType;

final class TeamPage extends PageType
{
    public function key(): string
    {
        return 'team';
    }

    public function label(): string
    {
        return 'Teampagina';
    }

    public function description(): string
    {
        return 'Vaste opzet: teamfoto, spelers en wedstrijden.';
    }

    public function strips(): array
    {
        return ['hero', 'players', 'matches', 'gallery'];
    }

    public function defaults(): array
    {
        return ['hero', 'players', 'matches'];
    }
}
```

`key()` follows the rules of a strip type key and is stored with every page (`cms_pages.type`), so it never changes once a page uses it. `label()` (the class name as words by default) and `description()` (none by default) are what editors see when they choose. `strips()` lists the keys of the strip types an editor can add; `null`, the default, allows every strip type. `defaults()` lists the strips a new page starts with, in order and as a draft, each with the defaults of its fields; a key may come back, and the default is none.

A page without a type is an ordinary page ("Gewone pagina"): every strip type, and it starts empty. Without page type classes every page is ordinary, and the wizard for a new page does not ask the type. With them, the wizard asks it first and the editor can change it in the basics of a page. A new type only decides which strip types can be added: strips already on the page stay, also those of a type it does not allow, and publishing never refuses them. A page whose type the site no longer defines keeps its key, takes every strip type and shows the key as "niet meer gedefinieerd".

Every definition is checked against the strip types when the catalogue is built; a mistake (an invalid or duplicate key, an empty `strips()`, a strip type that is not in the catalogue, a default that `strips()` does not allow) throws `InvalidPageType` or `DuplicatePageType` at once. Read the catalogue through `Made\CmsPackage\Content\PageTypes\PageTypes`: `app(PageTypes::class)->all()`, `->has('team')` and `->find('team')`; `ListAllowedStripTypes::run($page)` gives the strip types an editor can add to a page (the key of a page type works too). A class of a [collection](#news) in the folder is no page type.

Config keys: `page_types.path` (default `app_path('Cms/PageTypes')`) and `page_types.namespace` (default `App\Cms\PageTypes`).

## News

A site with news or a blog defines a collection: one PHP class in `app/Cms/Collections`, found like the page types. A collection is the page type of its articles (`key()`, `label()`, `description()`, `strips()` and `defaults()`, with the same rules) and names the page type of the site whose page lists them:

```php
namespace App\Cms\Collections;

use Made\CmsPackage\Content\Collections\Collection;

final class News extends Collection
{
    public function key(): string
    {
        return 'nieuws';
    }

    public function label(): string
    {
        return 'Nieuws';
    }

    public function overviewType(): string
    {
        return 'nieuwsoverzicht'; // a page type in app/Cms/PageTypes
    }

    public function strips(): array
    {
        return ['text', 'gallery'];
    }

    public function defaults(): array
    {
        return ['text'];
    }
}
```

`label()` is the name of the news screen everywhere in the CMS: the menu, the title and the trail of the screen, the way back in the edit bar, the link on the start page and the sentences that name the screen ("Terug naar Blog", "verdwijnt uit Blog"), and before the title of an article wherever it stands among the pages (Media, Alt-teksten, the Meta-overzicht: "Blog › De open dag"). Give it one: without, the CMS calls the screen after the class name ("News"). The word for one article stays "bericht", which fits any label ("Nieuw bericht").

An article is a page: it has a draft, publishing, a planned publication, versions and the edit shell. It hangs under the overview page, the one page with the overview type, and lives at its address plus its own slug (`/nieuws/open-dag`). It stays out of the tree, the menus and the pages screen: it never moves, never gets a page type, a menu or tags (`ArticleNotInTree`) and is never the parent of a page; a copy and a restored article go under the overview page there is then. Editors find the articles on [the news screen](#the-news-screen) and make one there with [Nieuw bericht](#nieuw-bericht).

- **The overview page.** An editor gives one page the overview type in the wizard or the basics. From then on no other page is offered that type (`ListOfferedPageTypes`), and creating, changing or restoring another page with it is refused (`OverviewPageTaken`). `FindOverviewPage::run($collection)` gives the page, `null` while there is none. While articles hang under it, the overview page keeps its type and cannot be deleted (`PageHasArticles`; its card Weghalen says how many articles hold it). A copy of it is an ordinary page.
- **Addresses follow.** Change the address of the overview page, or move it, and every article goes along; a published article, or one taken off the site, leaves a permanent redirect at its old address, as a page under it does. Pages under the overview page are allowed (`/nieuws/archief`); an address is never a page and an article at once (`PagePathTaken`).
- **Your responder** gets an article like any page, only while it is published: a draft and an article taken off the site answer 404. `$page->collection` holds the key of its collection (`null` for a page of the tree) and `$page->parent` is the overview page:

```php
Route::madeCms(fn (Page $page) => view($page->collection === null ? 'page' : 'article', ['page' => $page]));
```

- **Emphasis in the title.** An editor gives words of the title of an article emphasis with asterisks, as in a heading ("De \*open\* dag"). Print it with `<x-made-cms::emphasis :text="$page->title" />`. The title in Google, a shared link, the name in the edit bar and in the edit shell leave the asterisks out (`Emphasis::plain()`), and so does the address made from the title.
- **Who edits an article** is an editor who opens the screen Nieuws: [the screen of the article](#the-screen-of-an-article), the edit shell, the edit mode on the site and "Bewerken" in the edit bar follow the screen of the page (`Http\Cms\PageScreen`), and the edit shell goes back to the screen of the article. The SEO specialist opens the pages but not the news, so it gets the site as a visitor sees it. The routes of the pages screen answer 404 for an article.
- **One collection for now.** A second class throws `InvalidCollection` when the catalogue is built, and so does an overview type that is no page type of the site. The key is stored with every article (`cms_pages.collection`), so it never changes once an article uses it.

Read the catalogue through `Made\CmsPackage\Content\Collections\Collections`: `all()`, `has('nieuws')`, `find('nieuws')` and `ofOverviewType('nieuwsoverzicht')`. Query with `Page::query()->inTree()` (the pages of the tree), `->articles('nieuws')` and `->ofType('nieuwsoverzicht')`. `ListAllowedStripTypes::run($page)` follows the collection of an article. List the articles visitors see with `Article::paginate()` and `Article::newest()` (see [The news on the site](#the-news-on-the-site)); a query of your own reads only the published ones, `Page::query()->articles('nieuws')->published()`, because an article taken off the site keeps its date (`dated_at` says when it appeared, not that it is on the site; `Article::of()` and `DescribeArticle` do not look at the status). Articles are not yet in the link picker, but a link typed as the address of an article (`/nieuws/open-dag`) becomes a link to the article: it follows the article when its address changes, counts as a link to the site and breaks when the article goes; a deleted article waits on the news screen, not in the bin of the pages screen. A redirect to a published article works, and one to an article taken off the site answers 404 until it is back, which Redirects says.

Config keys: `collections.path` (default `app_path('Cms/Collections')`) and `collections.namespace` (default `App\Cms\Collections`).

### The fields of an article

Next to its title and address an article has a fixed set of fields that visitors see in the list of articles and above the article itself. They hold for the site at once, outside the draft, as the name and the address of a page do:

- **The author**, an editor (`cms_pages.author_id`), and whether visitors see the name (`author_shown`, on by default). An author who leaves the CMS takes the name off the article (`nullOnDelete`); the editors choose another.
- **The date**, the moment the article appeared (`dated_at`). The first publication gives it, also a planned one; a later one keeps it, also after the article was taken off the site. Editors change the day on [the card Publiceren](#the-screen-of-an-article) once it has one (`ChangeArticleDate`): today or earlier, and the time of day stays, so the order within a day does not shift.
- **The photo**, a file of the media library (`photo_id`). It counts as used in the library ("Open dag › Foto bij het bericht"), and it refuses what a shared link cannot show, as the share image does: a file that is gone, a document or an svg (`ArticlePhotoRefused`, its `reason` a `ShareImageRefusal`). Cropping and the alt text belong to the file.
- **The summary**, one or two sentences for the list of articles, at most 155 characters, as many as Google shows of a description (`ArticleSummary`, `ArticleSummaryTooLong`). An article without one shows the opening of its text.

Each card of the screen of an article stores its fields at once, all or nothing, and refuses a page of the tree (`NotAnArticle`):

```php
use Made\CmsPackage\Content\Actions\UpdateArticleBasics;
use Made\CmsPackage\Content\Actions\UpdateArticleListing;
use Made\CmsPackage\Content\Data\ArticleBasics;
use Made\CmsPackage\Content\Data\ArticleListing;

// The title, the address (null makes it from the title) and the author; a published article leaves a redirect at its old address.
UpdateArticleBasics::run($article, new ArticleBasics(title: 'De *open* dag', slug: 'open-dag', authorId: $editor->id, authorShown: true, editorId: $editor->id));

// The photo and the summary; null or nothing but spaces takes one away.
UpdateArticleListing::run($article, new ArticleListing(photoId: $media->id, summary: 'Honderd bezoekers speelden mee.', editorId: $editor->id));
```

The site gets an article with `Made\CmsPackage\Http\Site\Article::of($page)`: its `id`, its `title` (with the asterisks of its emphasis), its `href` (its address), its `date` (a `CarbonImmutable` in `app.timezone`, `null` while it never appeared), its `author` (the name, `null` for none or one visitors do not see), its `photo` (as an `Image` field renders it, with `srcset`), its `summary` (its own, else the opening of its text), its `words`, the number of words of the running text a visitor sees, `featured`, whether an editor put it at the top of the list, and its `overview`, the page it hangs under as `{id, title, href}` for the breadcrumb, with `href` `null` while that page is not published. Work out the time it takes to read from `words` at the speed of your own site. In the edit mode the words and the opening follow the draft, as the strips do. `DescribeArticle::run($page)` gives the same with the id of the author instead of the name.

```blade
@php($article = \Made\CmsPackage\Http\Site\Article::of($page))

<nav aria-label="Kruimelpad">
    @if ($article->overview['href'] ?? null) <a href="{{ $article->overview['href'] }}">{{ $article->overview['title'] }}</a>
    @elseif ($article->overview) {{ $article->overview['title'] }} @endif
</nav>
<h1><x-made-cms::emphasis :text="$article->title" /></h1>
<p>
    @if ($article->date) <time datetime="{{ $article->date->toIso8601String() }}">{{ $article->date->isoFormat('D MMMM YYYY') }}</time> @endif
    @if ($article->author) door {{ $article->author }} @endif
    {{ max(1, (int) ceil($article->words / 200)) }} min lezen
</p>
@if ($article->photo)
    <img src="{{ $article->photo['url'] }}" srcset="{{ $article->photo['srcset'] }}" sizes="100vw" alt="{{ $article->photo['alt'] }}" width="{{ $article->photo['width'] }}" height="{{ $article->photo['height'] }}">
@endif
<x-made-cms::strips :page="$page" />
```

For Inertia hand `Article::of($page)->toArray()` to the page as a prop: the same fields, the date as ISO 8601 in `app.timezone` (`'2026-12-08T10:30:00+01:00'`).

### The news on the site

The overview page shows its own strips and, below them, the articles visitors see. The CMS gives the articles; your view draws the list. Your responder knows the overview page by its type:

```php
use Made\CmsPackage\Http\Site\Article;
use Made\CmsPackage\Http\Site\Category;
use Made\CmsPackage\Http\Site\PlannedArticle;

Route::madeCms(function (Page $page) {
    if ($page->type !== 'nieuwsoverzicht') {
        return view($page->collection === null ? 'page' : 'article', ['page' => $page]);
    }

    $articles = Article::paginate(12);
    abort_if($articles->currentPage() > $articles->lastPage(), 404);

    return view('news', [
        'page' => $page,
        'articles' => $articles,
        'planned' => $articles->onFirstPage() ? PlannedArticle::all() : [],
        'categories' => Category::all(),
    ]);
});
```

- **The articles.** `Article::paginate($perPage = 12)` gives one page of the published articles, the featured ones first and then the others, each newest first by their date, as Laravel's `LengthAwarePaginator` of `Article`s, each with the fields of `Article::of()`. Mark a featured article with `$article->featured` if you like. The page comes from `?page=2`; pass `pageName:` for a name of your own or `page:` to choose it. A draft, a planned article and one taken off the site never show.
- **In the edit mode** only the strips of the overview page follow the draft: the list stays what visitors see, with the published summary and words of each article.
- **The links** of the paginator (`links()`, `nextPageUrl()`) lead to the address of the request with only the category it filters on, relative (`/nieuws?categorie=jeugd&page=2`), so never to the edit mode; `withQueryString()` takes a filter of your own along. A page past the last is empty: answer it with a 404, as above.
- **Categories.** `/nieuws?categorie=jeugd` shows only the articles of [a category](#categorieën); `Article::paginate()` and `PlannedArticle::all()` read it themselves, and a key that is not there (a category taken away or merged) filters nothing. `Category::all()` gives the categories in the order of the editors, each with its `key`, `name`, `href` (the overview page filtered on it, null while visitors cannot open that page), `current` (whether the address filters on it) and `articles` (the articles visitors see in it); leave out one without articles if you like, and link "Alle" to the overview page itself. An article and a planned article have `category`: `{key, name, href}`, or null. The name of the parameter is fixed, so these addresses always match. `Article::newest()` and `Article::featured()` never filter.
- **Binnenkort.** `PlannedArticle::all()` gives every planned article, the first moment first, with only its `id`, `title`, `date` (the moment it appears, in `app.timezone`), `photo` and `category`: never its text, its summary or its author. Do not link it: its address answers 404 until the moment. Leave it out when your site announces nothing.
- **The newest few** on another page, such as the home, come from a strip type of your site: `with()` returns `['berichten' => Article::newest((int) $values['aantal'])]` and the view of the strip draws them. `newest()` is always the newest, featured or not.
- **The featured articles** on another page, such as a strip on the home with the news an editor put up front, come from `Article::featured()`, every featured article visitors see newest first, or `Article::featured(3)` for the first three.
- **The menu** marks the overview page on an article too: compare `$item->id` with `$article?->overview['id'] ?? $page->id`.

```blade
<x-made-cms::strips :page="$page" />

@if ($categories !== [])
    <nav aria-label="Filter op categorie">
        <a href="/{{ request()->path() }}" @if (! collect($categories)->contains('current', true)) aria-current="page" @endif>Alle</a>
        @foreach ($categories as $category)
            @if ($category->articles > 0)
                <a href="{{ $category->href }}" @if ($category->current) aria-current="page" @endif>{{ $category->name }}</a>
            @endif
        @endforeach
    </nav>
@endif

@if ($planned !== [])
    <h2>Binnenkort</h2>
    <ul>
        @foreach ($planned as $soon)
            <li><x-made-cms::emphasis :text="$soon->title" />, verschijnt op {{ $soon->date->isoFormat('D MMMM [om] HH:mm') }}</li>
        @endforeach
    </ul>
@endif

@foreach ($articles as $article)
    <article>
        @if ($article->photo)
            <img src="{{ $article->photo['url'] }}" srcset="{{ $article->photo['srcset'] }}" sizes="(min-width: 60em) 33vw, 100vw" alt="{{ $article->photo['alt'] }}" width="{{ $article->photo['width'] }}" height="{{ $article->photo['height'] }}">
        @endif
        @if ($article->category) <a href="{{ $article->category['href'] }}">{{ $article->category['name'] }}</a> @endif
        @if ($article->date) <time datetime="{{ $article->date->toIso8601String() }}">{{ $article->date->isoFormat('D MMMM YYYY') }}</time> @endif
        <h2><a href="{{ $article->href }}"><x-made-cms::emphasis :text="$article->title" /></a></h2>
        <p>{{ $article->summary }}</p>
    </article>
@endforeach

{{ $articles->links() }}
```

With Inertia, hand the paginator, the planned articles and the categories to the page as props, next to `meta` and `strips` (see [Serving pages](#serving-pages)): `'articles' => $articles` gives `{data, current_page, last_page, prev_page_url, next_page_url, …}` with each article as `Article::of()->toArray()`, `'planned' => PlannedArticle::all()` a list of `{id, title, date, photo, category}` and `'categories' => Category::all()` a list of `{key, name, href, current, articles}`. `Emphasis` stands for the words between asterisks printed as in [Emphasis](#emphasis):

```tsx
{planned.length > 0 && (
  <ul>
    {planned.map((soon) => (
      <li key={soon.id}><Emphasis text={soon.title} />, verschijnt op {new Date(soon.date).toLocaleString('nl-NL', { day: 'numeric', month: 'long', hour: '2-digit', minute: '2-digit' })}</li>
    ))}
  </ul>
)}
{articles.data.map((article) => (
  <article key={article.id}>
    {article.photo && <img src={article.photo.url} srcSet={article.photo.srcset} sizes="(min-width: 60em) 33vw, 100vw" alt={article.photo.alt} width={article.photo.width} height={article.photo.height} />}
    {article.date && <time dateTime={article.date}>{new Date(article.date).toLocaleDateString('nl-NL', { day: 'numeric', month: 'long', year: 'numeric' })}</time>}
    <h2><Link href={article.href}><Emphasis text={article.title} /></Link></h2>
    <p>{article.summary}</p>
  </article>
))}
<nav aria-label="Meer berichten">
  {articles.prev_page_url && <Link href={articles.prev_page_url} rel="prev">Nieuwere berichten</Link>}
  {articles.next_page_url && <Link href={articles.next_page_url} rel="next">Oudere berichten</Link>}
</nav>
```

```vue
<ul v-if="planned.length">
  <li v-for="soon in planned" :key="soon.id">
    <Emphasis :text="soon.title" />, verschijnt op {{ new Date(soon.date).toLocaleString('nl-NL', { day: 'numeric', month: 'long', hour: '2-digit', minute: '2-digit' }) }}
  </li>
</ul>
<article v-for="article in articles.data" :key="article.id">
  <img v-if="article.photo" :src="article.photo.url" :srcset="article.photo.srcset" sizes="(min-width: 60em) 33vw, 100vw" :alt="article.photo.alt" :width="article.photo.width" :height="article.photo.height" />
  <time v-if="article.date" :datetime="article.date">{{ new Date(article.date).toLocaleDateString('nl-NL', { day: 'numeric', month: 'long', year: 'numeric' }) }}</time>
  <h2><Link :href="article.href"><Emphasis :text="article.title" /></Link></h2>
  <p>{{ article.summary }}</p>
</article>
<nav aria-label="Meer berichten">
  <Link v-if="articles.prev_page_url" :href="articles.prev_page_url" rel="prev">Nieuwere berichten</Link>
  <Link v-if="articles.next_page_url" :href="articles.next_page_url" rel="next">Oudere berichten</Link>
</nav>
```

`ListArticles::run($collection, new ArticleFilter(page: 2, perPage: 12, category: 'jeugd'))` (`selection:` `ArticleSelection::Overview`, the default, `Newest` or `Featured`; `category:` a key, and `$list->category` the one it filtered on), `ListPlannedArticles::run($collection, 'jeugd')` and `ListSiteCategories::run($collection)` give the same with ids and facts instead of names and dates in `app.timezone`; `Collections::firstOrFail()` gives the collection of the site.

### The news screen

The news screen at `/made-cms/news` lists every article of the collection, for every editor who opens `Screen::News` (the menu lists it under "Verzamelingen", without a number). A site without a collection still shows "komt eraan" there. Beside the heading of the list, "Categorieën instellen" leads to [Categorieën](#categorieën); once there are categories and articles, "Categorieën beheren" sits at the foot of the window Categorie instead.

- **How the news stands**: four cards above the list count the live articles (and the day the latest appeared), the planned ones (and when the next appears), the ones with changes in a draft (split in never published, live with changes and taken off the site) and the ones that ask for attention (with why).
- **The groups**: "Nog niet op de site", the planned articles by the moment they appear and then the drafts, last changed first; "Uitgelicht", the featured articles on the site, only while there is one; and "Op de site", newest first by the date of the article, as the overview page shows them ("Verder op de site" below Uitgelicht). Each group opens and closes; the browser remembers it next to the blocks of the pages screen. A row shows the photo of the article small, its title (which opens [the screen of the article](#the-screen-of-an-article)), its address short (`…/open-dag`, the whole address on hover), what it asks for attention or how it stands ("verschijnt op 1 november om 09:00", "nog leeg, nooit gepubliceerd", "concept sinds 5 dec", "van de site gehaald", "komt terug op 3 november om 09:00"), when it appeared and its author or when it changed and by whom, its category (a link that filters the list on it, or takes that filter away again), its pill (Live, Ingepland or Concept), a star and "Bewerken". The CMS counts no visitors per article; they come with the statistics of Google.
- **Uitlichten**: the star of a row puts an article at the top of the overview page, above newer articles, at once and outside its draft; the row of a featured article outside the group Uitgelicht says "Uitgelicht", or "Wordt uitgelicht" while it is not on the site, where it stays featured until it is back. A notice under the filters says what happened, with "Ongedaan maken", and the list comes back with its search. Above three featured articles the group warns that the newest news sinks away; there is no limit. The switch "Uitgelicht" in the card Publiceren of [the screen of the article](#the-screen-of-an-article) does the same, and so does `SetArticleFeatured::run($article, new ArticleFeaturing(featured: true, editorId: $editor->id))`, which refuses a page of the tree (`NotAnArticle`). Taking an article off the site, deleting and restoring it keep it featured; a copy is not.
- **Search and filters**: "Zoek een bericht" finds an article by a piece of its title, its address or the name of its category; the window Status (Live, Ingepland, Concept), the window Categorie (only with categories: each in their order, and "Zonder categorie" last while an article has none) and the switches "Uitgelicht", "Vraagt aandacht" and "Wijzigingen in concept" narrow it, each with its number of articles over the whole collection. The list then shows one list "Gevonden", what is not on the site yet first, with a chip per choice and "Wis filters". It works as on the pages screen, also without a script, and lives in the address: `?q=open&status[]=live&status[]=planned&category[]=jeugd&category[]=no_category&featured=1&attention=1&changes=1`. A category that is gone is left out of the search.
- **Hundreds of articles**: what is not on the site yet always shows whole; the articles on the site and what a search finds come 50 at a time, with "Meer tonen" (`?shown=100`, the focus on the first article that came in). The counts and the search cover every article.
- **Before the overview page exists** the screen says how to get it: "Nieuwe pagina" opens the wizard with the overview type chosen (`/made-cms/pages/new?type=nieuwsoverzicht`; `?type=` chooses any type the wizard offers), and "Naar Pagina’s" leads to a page that exists, to give it the type in its basics. Once the overview page is published, "Nieuws op de site" opens it.
- **Verwijderde berichten**: below the list, whatever the search, every deleted article with the address it gets back, the day it was deleted and "Terugzetten", until `pages.keep_deleted_days` (30) have passed and `made-cms:prune` removes it. It comes back under the overview page there is then, as a draft or live as it was; without an overview page the row says to make or restore that page first. A restore that cannot go through comes back to this block and says why, naming the article, and the address when another page or article took it.

`OpenNewsOverview::run($collection, new NewsSearch(text: 'open', states: [ArticleState::Live], attention: true))` gives the same overview: the overview page, both groups in their order, what the search finds (`$found`), the options of Status with their counts, what each article asks for attention and the deleted articles (`$deleted`). `ArticleState::of($page->status, $page->publish_at)` is the word of an article, and `ListAttentionByPage::run('nieuws')` what every article of a collection asks for attention. Until an article has a description of its own for Google, every live article asks for one.

### Categorieën

"Categorieën instellen" on the news screen, "Categorieën beheren" once there are some, opens `/made-cms/news/categories`, for every editor who opens the news screen. With categories the editors divide the articles; an article holds at most one. Without categories nothing asks for one, and nothing changes for visitors.

- **Choosing**: [Nieuw bericht](#nieuw-bericht) asks for the category in its first step, with the one used most chosen and "Geen categorie" last; De basis on [the screen of an article](#the-screen-of-an-article) changes it, and In het kort names it. A copy keeps the category of the article.
- **Filtering**: the window Categorie and the label in a row on [the news screen](#the-news-screen), and `?categorie=` on [the site](#the-news-on-the-site).

- **Adding**: "Nieuwe categorie" at the bottom adds one at the end of the list. A name holds at most 40 characters and is one name in any capitals: "jeugd" is refused while "Jeugd" is there. The articles that are there stay without a category.
- **Renaming**: "Hernoemen" on a card. Visitors see the new name at once; the key in the address of the site stays what the first name made of it, so a link to `/nieuws?categorie=jeugd` keeps working. A name another category has asks to merge the two: the articles go to that category, which keeps its own name, and the first one goes.
- **The order**: drag a category by its grip, or give the grip the focus and use the arrows up and down. The list is the order of the filter on the site. The card says where it went, and so does a screen reader.
- **Taking away**: "Weghalen" on a card asks where its articles go, live, planned and drafts alike: another category, or "Geen categorie". A category without articles goes after one confirmation.

Every step works at once, without a script too except moving, and says once what happened. In code:

```php
use Made\CmsPackage\Content\Actions\CreateCategory;
use Made\CmsPackage\Content\Actions\DeleteCategory;
use Made\CmsPackage\Content\Actions\ListCategories;
use Made\CmsPackage\Content\Actions\MoveCategory;
use Made\CmsPackage\Content\Actions\RenameCategory;
use Made\CmsPackage\Content\Data\CategoryDestination;
use Made\CmsPackage\Content\Data\NewCategory;

$youth = CreateCategory::run(new NewCategory(collection: 'nieuws', name: 'Jeugd'));
RenameCategory::run($youth->id, 'Jeugdnieuws');
RenameCategory::run($results->id, 'jeugdnieuws', merge: true); // puts Uitslagen together with Jeugdnieuws
MoveCategory::run($youth->id, 0); // the first place
DeleteCategory::run($club->id, CategoryDestination::category($youth->id)); // or CategoryDestination::none()

$categories = ListCategories::run('nieuws'); // in their order, each with its articles, and the articles without one

// The category of an article: chosen when it comes to be, changed with its basics (null for none).
CreateArticle::run(new NewArticle(collection: 'nieuws', title: 'Jeugdkamp', slug: null, photoId: null, summary: null, categoryId: $youth->id, editorId: $editor->id));
```

They refuse a name another category has (`CategoryNameTaken`), an empty name (`InvalidCategoryName`), one that is too long (`CategoryNameTooLong`), a place outside the list (`InvalidCategoryPosition`), a category or destination that is not there (`CategoryNotFound`) and taking away a category with articles without saying where they go (`CategoryDestinationMissing`). `CreateArticle` and `UpdateArticleBasics` refuse a category of another collection or one that is gone (`CategoryNotFound`).

### Nieuw bericht

"Nieuw bericht" on the news screen, and the chip "Nieuw bericht" on the start page, open `/made-cms/news/new` for every editor who opens the news screen, once a page lists the articles (before that the address leads to the news screen, which says how to make one). One form asks in two steps:

1. **The title and the address.** The address follows the title under the overview page (`/nieuws/de-open-dag`, the asterisks of emphasis left out); "Zelf aanpassen" opens the last part of it. With [categories](#categorieën) the category comes below them, the one used most chosen and "Geen categorie" last.
2. **What visitors see in the list**: a photo and a summary, both optional, beside a sketch of the article in the list that follows the title, the photo and the summary as the editor types. The sketch is roughly what the site shows: how the list really looks is up to the site. The photo is chosen from Media, uploaded or dragged onto the field, and goes through the crop step for its shape and its alt text; a counter keeps the summary within 155 characters.

"Bericht aanmaken" creates a draft that nobody sees yet, written by the editor, with the strips its collection starts with (`defaults()`). Klaar says what the list still misses (a photo, a summary, which the editor adds on the screen of the article under "In de lijst") and offers "Nu schrijven op de site", the edit shell of the article, "Naar het bericht", [its screen](#the-screen-of-an-article), or "Later", its row on the news screen. When the address is taken, the steps go back to the address with the first free one filled in (`open-dag-2`, then `open-dag-3`), and the photo and the summary stay. "Nieuwe pagina" proposes a free address the same way. Without a script both steps show at once and the form works the same.

In code an article comes to be only through `CreateArticle`, all or nothing, as a draft under the overview page:

```php
use Made\CmsPackage\Content\Actions\CreateArticle;
use Made\CmsPackage\Content\Data\NewArticle;

// The slug, the photo, the summary and the category are optional; a null slug makes it from the title.
$article = CreateArticle::run(new NewArticle(collection: 'nieuws', title: 'De *open* dag', slug: null, photoId: $media->id, summary: 'Kom een balletje slaan.', categoryId: $club->id, editorId: $editor->id));
```

It refuses what a page or the fields of an article refuse (`InvalidPageSlug`, `PageSlugTooLong`, `PagePathTooLong`, `PagePathTaken` with the address in `$path`, `ArticleSummaryTooLong`, `ArticlePhotoRefused`), throws `OverviewPageMissing` while no page lists the articles and `UnknownCollection` for a key the site does not define. A redirect at the address makes way, as for a new page, and `PageCreated` is dispatched once, after the commit.

### The screen of an article

`/made-cms/news/{id}` shows one article, for every editor who opens the news screen; a page of the tree answers 404 there, as an article does on the routes of the pages screen. Its text is written on the site, in the edit shell ("Bewerken op de site"); this screen holds its settings and how it stands, in the cards of the screen of a page:

- **The head**: the title without its asterisks, the pill (Live, Ingepland, Concept), the address and, for a live article, "Bekijk op de site", with "Dupliceren" before "Bewerken op de site". Duplicating makes a draft "Open dag (kopie)" under the overview page at its address plus `-kopie`, with the strips as an editor works on them, the photo, the summary, whether the writer is shown, the meta and the share image; the editor who copies it is its writer, and it gets its date at its first publication. The screen of the copy opens.
- **Publiceren**: when visitors see the article, with what can be done now; every button works at once. A draft has "Publiceren" and "Inplannen", a planned article "Nu publiceren", "Moment wijzigen" and "Planning weghalen", a live one "Van de site halen", after a confirmation that says what visitors get and how many pages link to it and redirects send to it, which work again once it is back. Planning and changing the moment open a field for the day and the time in the card, in `app.timezone`. A live article with changes in its draft publishes them in the edit shell; "Moment wijzigen" in the bar of the edit shell and a late plan lead to this card. Below, the date of the article, with "Wijzigen" once it appeared, and the switch "Uitgelicht", which puts the article at the top of the overview page at once (see Uitlichten on [the news screen](#the-news-screen)). Each form works without a script and goes back to the card, which says once what happened (`POST /made-cms/news/{id}/publish`, `PUT` and `DELETE /made-cms/news/{id}/schedule`, `POST /made-cms/news/{id}/offline`, `PUT /made-cms/news/{id}/date`, `POST /made-cms/news/{id}/featured`).
- **Hoe het ervoor staat**: what the article asks for attention, each point with the way to fix it. Next to the points of a page an article asks for a photo and a summary (both only here, not in the list of the news screen) and for an alt text of its photo, and a live article with changes in its draft says so at once; after five days that becomes "Het concept staat al 5 dagen open", in the list too.
- **De basis**: the title (with its emphasis), the address (a live article leaves a redirect at the old one), the category (only with [categories](#categorieën), "Geen categorie" last), the writer, chosen from the editors who open the news (the writer it has stays in the list, also one who no longer opens it), and whether visitors see the name. `ListScreenEditors::run(Screen::News, keep: $article->author_id)` gives that list.
- **In de lijst**: the photo and the summary beside a sketch of the article in the list of the site, as in [Nieuw bericht](#nieuw-bericht).
- **Wat erin staat**, **Hoe Google het ziet**, **Hoe je link gedeeld wordt** and **Wat er eerder gebeurde**: the strips, the meta of Google with the switch of the sitemap, the share image and the versions, as for a page. Their routes (`pages/{page}/meta`, `pages/{page}/share-image`, `pages/{page}/versions/{n}/restore`) open by the screen of the page and go back to it.
- **Verwijderen**, the last card: what deleting does. An article that is live or was taken off the site may be in Google or shared, so the CMS first asks where its visitors go: the overview page (the proposal; the page above it while the overview page is a draft), another page or article, or nowhere (a dead end). The redirect it leaves takes the links on the site along, as for a page. A draft or a planned article goes with one confirmation, and its plan lapses. The news screen then says what happened, with "Terugzetten". The routes are those of a page (`POST pages/{id}/duplicate`, `DELETE pages/{id}`, `POST pages/{id}/restore`), which open by the screen of the page.
- **In het kort**: the article in one sentence ("Live en uitgelicht sinds 15 oktober."), its status, when it appeared or appears, its category, its writer, whether it is featured, its photo and its strips. An article taken off the site keeps the day it appeared, also when it is planned to come back.

De basis and In de lijst each save on their own with a plain form (`PUT /made-cms/news/{id}`, `PUT /made-cms/news/{id}/listing`); while what a card holds differs from what it showed, it says "Niet opgeslagen", and right after saving "Opgeslagen". A refusal goes back to the card with what was typed, a taken address with a free one filled in.

Taking an article off the site keeps everything but its status: it is a draft again, with what was live, its draft, its versions and its date, and a plan goes. Its address answers 404 and stays taken, its links on the site drop out and its redirects answer 404 until it is published again, which puts it back under its old date. In code:

```php
use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Actions\ChangeArticleDate;
use Made\CmsPackage\Content\Actions\TakeArticleOffline;
use Made\CmsPackage\Content\Data\ArticleDate;

// Only a live article (ArticleNotLive); dispatches PageTakenOffline after the commit.
TakeArticleOffline::run($article, $editor->id);

// Only an article with a date (ArticleNotDated), a day of today or earlier (ArticleDateInFuture); the time of day stays.
ChangeArticleDate::run($article, new ArticleDate(day: CarbonImmutable::parse('2026-11-02'), editorId: $editor->id));
```

Both refuse a page of the tree (`NotAnArticle`). Publishing and planning use `PublishPage`, `SchedulePublication` and `CancelScheduledPublication`, as for a page; a site that empties a cache on `PagePublished` listens to `PageTakenOffline` too. `ArticleState::takenOff($page->status, $page->dated_at)` says whether an article was on the site and was taken off it, and `ArticleState::wasOnSite()` whether a page stood on the site at all (published, or taken off it).

`DuplicatePage::run($article, editorId: $editor->id)`, `DeletePage::run($article, $destinationId, $editor->id)` and `RestorePage::run($article, $editor->id)` work for an article as for a page. Copying and restoring go under `FindOverviewPage` and throw `OverviewPageMissing` while no page lists the articles; `ListDeletedPages::run()->ofCollection('nieuws')` gives the deleted articles, `->inTree()` the deleted pages of the tree.

### Moving existing news

A site that had news or a blog before it had a collection gets those articles in Nieuws in one of two ways. First define the collection and give one page its overview type (`/blog` for a blog).

**Pages that are already in the CMS** become articles with a command. Name their addresses, or take every page right under the overview page with `--all`:

```bash
php artisan made-cms:convert-to-article /blog/open-dag /club/jubileum
php artisan made-cms:convert-to-article --all
```

It first shows a table with what happens to each page (its address, the date it gets, the menus it leaves, the tags it loses and what it refuses), asks once, and then converts each page on its own, so a refusal stops only that page. `--force` converts without asking; without a terminal to ask in, it converts nothing. It ends with an error when one of the pages could not be converted. What converting does:

- The page keeps its id, so its strips, its draft, a plan, its versions, its meta, its share image and where it uses files and links stay as they are.
- A page right under the overview page keeps its address. Any other moves there (`/club/jubileum` becomes `/blog/jubileum`), and a published page leaves a permanent redirect at its old address, as moving a page does.
- Its date is the publication of the oldest version it kept, else its last publication; a draft gets its date when it is first published. `made-cms:prune` keeps only the newest versions, so a page that had more than that dates from the oldest one left. Editors change the day afterwards on the card Publiceren.
- It has no author, so the site shows no name nobody chose; editors choose one in De basis. The photo, the summary and the category start empty.
- It leaves the main menu and every other menu of the site, whose pages close up, and loses its tags and its page type; the tags themselves stay.
- Strips the collection does not take stay on the article, but editors cannot add them again; the table names them.
- It refuses the home page, an article, the overview page, a page with pages under it (deleted ones too, which would come back under an article) and a page whose address under the overview page is taken.

In code, `PreviewPageConversion::run(new PageToArticle($page->id, 'nieuws'))` says what converting does without writing anything (a `PageConversion`, its `refusal` a `ConversionRefusal` or `null`), and `ConvertPageToArticle::run(new PageToArticle($page->id, 'nieuws'))` converts, all or nothing, and throws `PageNotConvertible` (with the same `reason`), `PagePathTaken`, `PagePathTooLong`, `PageNotFound`, `UnknownCollection` or `OverviewPageMissing`. It dispatches `PageConvertedToArticle` after the commit, on which the sitemaps are built again.

**Articles from outside the CMS**, such as those of an older site, are read in by the site itself, with the Actions that make and fill an article. A seeder or a command of the site does, for each article:

```php
use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Actions\ChangeArticleDate;
use Made\CmsPackage\Content\Actions\CreateArticle;
use Made\CmsPackage\Content\Actions\PublishPage;
use Made\CmsPackage\Content\Actions\UpdateArticleBasics;
use Made\CmsPackage\Content\Actions\UpdateStrip;
use Made\CmsPackage\Content\Data\ArticleBasics;
use Made\CmsPackage\Content\Data\ArticleDate;
use Made\CmsPackage\Content\Data\NewArticle;

// 1. The article under the overview page, with the strips of defaults() in its draft; no editor is needed.
$article = CreateArticle::run(new NewArticle(collection: 'nieuws', title: $old->title, summary: $old->intro));

// 2. Its strips: fill the ones it started with (AddStrip adds more).
UpdateStrip::run($article, $article->draft_strips[0]['id'], ['tekst' => $old->body], chooseLevels: false);

// 3. Publish; this dates the article today.
PublishPage::run($article);

// 4. The day it appeared before: today or earlier; the time of day stays that of the import.
ChangeArticleDate::run($article, new ArticleDate(CarbonImmutable::parse($old->published_on)));

// 5. The author (an editor, or null for none) and the category.
UpdateArticleBasics::run($article, new ArticleBasics(title: $old->title, slug: null, authorId: $editorId, authorShown: true, categoryId: $categoryId));
```

Between steps 3 and 4 the article is on the site for a moment with the date of today. Who wrote an article that has no editor in the CMS is up to the site: no author, or an editor it makes for it.

## Forms

The CMS keeps the forms of your site: each has a name, fields in a fixed order (a line of text, a longer text, an e-mail address, a phone number, a number, a date, one or more of a few options, a list to choose from, or a box to tick), settings and a state. A draft takes nothing yet, an open form takes submissions and a closed one no longer does. Every form has a key that never changes, made from its first name (`contact`, `proefles-aanvragen`). A field an editor removes stays with what was sent with it, and no new field ever gets its key. An editor makes a form on [the screen Formulieren](#the-screen-formulieren), the code of the site can [set one up](#forms-from-the-code-of-the-site), and the site puts a form in a page with [`<x-made-cms::form>`](#a-form-on-the-site). Changing, opening and closing a form on a screen, the field that lets an editor choose the form of a strip and the submissions follow in the next versions.

Each kind of field has its own settings and checks what a visitor sends. `CheckAnswers::run($form, $request->input())` gives the tidied answers by the key of each field, and for each field that refuses its answer an `AnswerRefusal`; `AnswerMessage::of($refusal)` is the sentence to show right under that field (`Vul dit veld in.`, `Vul een postcode in, zoals 1234 AB.`). `DescribeFieldInput::run($field)` gives the attributes for its input (`type`, `inputmode`, `autocomplete`, `maxlength`, the `min` and `max` of a date, `required`), to set as they are in Blade, Vue or React. Once a form has been open, the kind of a field stays: a field of another kind takes its place as a new field.

A submission goes to the address of the form. A form without an address of its own mails to the default address of the site at that moment:

```env
MADE_CMS_FORMS_MAIL_TO=info@example.org
```

Change it and every form without an address of its own follows. Without an address of its own and without this one, a form cannot open; a default address that is not an e-mail address counts as none.

Config key: `forms.mail_to`.

### A form on the site

Put a form in a view with its key, spelled exactly as in the CMS, also in the view of a strip:

```blade
<x-made-cms::form key="contact" />
```

It is plain HTML that works without a script: the fields in their order with "(niet verplicht)" behind the label of a field a visitor may leave empty, and the button Versturen. The CMS checks the answers; the browser does not (`novalidate`), so every visitor reads the same sentences, in the language of the request.

- **Something is wrong.** The visitor comes back to the form with everything they typed. The sentence stands right under its field, and the cursor in the first one.
- **Something else.** Whoever writes something down at "Anders, namelijk" without choosing it has chosen it; an option they did choose counts over it.
- **Sent.** The thank-you text of the form stands in its place (`Bedankt! Je formulier is verstuurd.` when the form has none), until the visitor opens the page again. A form with a thank-you page sends the visitor there; when a visitor cannot open that page, because it is gone or not published, they read the thank-you text.
- **Closed.** A closed form shows `Dit formulier is gesloten.` When it closed while the visitor was typing, they read that nothing was sent and get back what they filled in, once.
- **A draft, or a key no form has,** shows nothing. In the [edit mode](#edit-mode) an editor sees a draft too, and the button is off: from there nothing is sent.
- **The page stood open too long.** Most visitors never notice: Laravel takes a form when the browser says it comes from your own site (`Sec-Fetch-Site: same-origin`), also after the session ran out. A browser that does not say so, such as an old one or any browser on a site without https, needs the token in the form. When that one ran out, the visitor comes back with what they typed and is asked to send the form once more. What another site posts to the form comes back empty.
- **Too often.** One network sends one form at most 10 times a minute and 60 times an hour. After that the visitor reads how long to wait and keeps what they typed. Behind a proxy that only works when the app trusts it (`trustProxies`); otherwise every visitor shares one limit.

The form goes to `POST /made-cms/site/forms/{key}` in the `web` middleware group of your app, for the session and the CSRF token. When your app checks only the origin (`preventRequestForgery(originOnly: true)`), Laravel never looks at the token: a browser that does not say where a form comes from gets a 403, here as at every other form of your site.

**The same form twice in a page.** Give the second one a place, so the answer goes back to the right one and no id stands in the page twice: letters, digits and hyphens, at most 64.

```blade
<x-made-cms::form key="contact" place="voettekst" />
```

**Style.** The package brings no stylesheet. Style the form by its classes: `made-cms-form` with `--sent` or `--closed`, `__field` with `--<kind>` (`--short-text`, `--email`, `--choices`, …) and `--wrong`, `__label`, `__optional`, `__option`, `__other`, `__unit`, `__link`, `__counter`, `__message`, `__help`, `__notice`, `__submit`, `__thanks`, `__closed` and `__answers`. Attributes you give the component land on its outer element, except an `id`: the form keeps its own. An answer goes back to that id or to an input, so keep room above both; the label then stays in view, also under a fixed header:

```css
.made-cms-form,
.made-cms-form :is(input, textarea, select) {
    scroll-margin-top: 6rem;
}
```

For other HTML, publish the views (`made-cms-package-views`) and change `components/form.blade.php`, `components/form-field.blade.php` and `components/form-field-foot.blade.php`. Keep the names, the ids and the hidden fields: the CMS reads the names, and an answer goes back to the ids.

**The counter.** Under a long text with a limit and a counter stands `Hoogstens 500 tekens.`; a small script of the package turns it into `12 van 500 tekens`. The page loads it only when a field counts. A Content Security Policy needs `'self'` in `script-src` for it, and in `form-action` for the form itself.

**Do not keep a page with a form in a full-page cache** (a CDN "cache everything" rule, `spatie/laravel-responsecache`). The answer to a form stands in the page the visitor comes back to: out of a cache they read no thanks and no message, and a page that is cached right after sending can show everyone what one visitor typed. The token in it is of one visitor too, so the form fails for a browser that needs it. With the `cookie` session driver a long answer does not fit in the session; use another driver.

#### Vue and React

`VisitorForm::find('contact')` (with the place as second argument) gives the same form as data, for a prop of an Inertia page or a route of your own; `null` for a draft and a key no form has.

```php
use Made\CmsPackage\Http\Site\VisitorForm;

return Inertia::render('Contact', ['form' => VisitorForm::find('contact')]);
```

| Key | What it holds |
|---|---|
| `id`, `key`, `place`, `state` | the id for the form element, the key, the place, and `draft`, `open` or `closed` |
| `action` | where the form goes; `null` when it cannot be sent |
| `hidden` | the hidden fields that go along, by name (`_token`, `_page`, `_place`) |
| `novalidate`, `submit` | always `true`, and the text of the button |
| `notice` | a sentence above the fields, or `null` |
| `thanks` | the thank-you text right after sending, in place of the fields, or `null` |
| `closed` | `{text, answers: [{label, answer}]}` in place of the fields, or `null` |
| `fields` | the fields, in order |

A field holds `key`, `kind`, `label`, `optional`, `help`, `message` (what is wrong), `focus` (the first field that is wrong), `id`, `name`, `value`, `attributes` for its input and `ids` for its message, help and counter. Where its kind has them it also holds `options` (`{id, value, label, chosen}`) with `group`, the attributes of their fieldset, `placeholder` (the empty option of a select), `other` and `again` (a second input with its own `id`, `name`, `label`, `value` and `attributes`; `again` with a `message` too), `unit`, `counter` (`{max, limit, text}`) and `link` (`{href, text, target, rel}`).

A plain `<form method="post">` with the hidden fields works as in Blade. Draw the page in the browser only, and the input is not there yet when the browser looks for it: put the cursor in the field with `focus` yourself. To stay on the page, send the form with `Accept: application/json`:

```js
const response = await fetch(form.action, {
    method: 'POST',
    headers: { Accept: 'application/json' },
    body: new FormData(event.target),
});
```

| Status | Answer |
|---|---|
| `200` | `{thanks}`, the text in place of the form, or `{redirect}`, the page to go to |
| `409` | closed meanwhile: `{message, answers: [{label, answer}]}` |
| `419` | the session ran out: `{message, token}`; put the token in `_token` and let the visitor send again |
| `422` | `{message, errors}`: by the key of each field a list with its sentence |
| `429` | too often: `{message}`, with `Retry-After` in seconds |
| `404` | no form a visitor can send |

To take the answers in a route of your own instead, use `ReceiveSubmission`, as below.

### Submissions and their mail

`ReceiveSubmission::run(new Submission($form, $request->input(), $page, $network))` takes what a visitor sends with a form. `$page` is the path of the page the form stood on (`/contact`), `$network` the network of the visitor, which limits the confirmations: an IPv4 address as it is and an IPv6 address as its /64 (`VisitorNetwork::of($request->ip())`), because one connection gets a whole /64 to pick addresses from. It checks the answers itself and throws `AnswersRefused` with an `AnswerRefusal` per field (`$exception->refusals`) when one refuses its answer, and `FormNotTakingSubmissions`, with the state of the form, when it is not open. Otherwise it keeps the submission and gives it back.

Right after the answer is sent, the CMS mails the submission to whoever the form mails to: every answered field with its label, a long text in a box of its own, the page and the moment, with a reply that goes straight to the visitor when the visitor gave an e-mail address. The CMS keeps a submission only until that mail is out, with the answers encrypted with the key of the app: when you change `APP_KEY`, put the old key in `APP_PREVIOUS_KEYS` until the submissions that wait are mailed, or they can no longer be read. When the mail fails, it tries again after 5 minutes, after an hour and then every 6 hours, through `made-cms:forms:mail` in the [scheduler](#scheduler); a submission that could still not be mailed after 30 days goes. Each failure writes a warning in the log of the site, with the ids, the reason (`no_address`, `no_connection`, `refused`, `other`) and the class and code of the exception, never its message or what the visitor sent. Only a mail the mail server turned down for good is `refused`; a login it refuses, a limit and a failing mail service are `no_connection`, which ends the round, so the CMS does not log in a hundred times and get the account blocked. `ListHeldSubmissions::run()` says per form how many submissions wait, since when and why the last attempt failed. A submission whose first attempt is more than ten minutes late waits too, without a last attempt. When an attempt is that late and `made-cms:forms:mail` did not run in the last ten minutes either (it notes each round in the cache), the scheduler does not run (`schedulerStopped`).

When the form confirms (`confirms`) and the visitor gave an e-mail address, the visitor gets a confirmation too. It is a fixed text of the site, with nothing the visitor typed in it, so nobody can use the form to send a text of their own to someone else's address: which form, on which site and when (not the page: its address comes from the visitor too), what the form is for, and that a reply goes to whoever the form mails to. It sends from the address of the site (`mail.from.address`) with the name of the site, at most 3 times an hour to one address and 20 times an hour from one network. It is the site's mail, without anything of Made CMS: publish the views and make `mail/form-confirmation.blade.php` and `mail/form-confirmation-text.blade.php` your own.

```bash
php artisan vendor:publish --tag="made-cms-package-views"
```

### The screen Formulieren

The screen Formulieren at `/made-cms/forms` (the admin and the webmaster) shows how every form stands: whether it is open, how many submissions it got and when last, who it mails and whether the sender gets a confirmation. When the mail of a submission waits, its row says how many wait, when mailing was tried last and why it failed, and whether the CMS tries again by itself or the scheduler does not run. "Opnieuw sturen" tries at once, at most 25 submissions and starting no mail after 15 seconds; the rest goes with the next round of `made-cms:forms:mail`. A try that fails does not put off the next scheduled attempt. When the mailer of the site keeps its mail (`log`, `array`, or a failover that may fall back on one), the screen warns that what visitors send reaches nobody, and the button is not there.

The numbers come from a count per form and day (`cms_form_tallies`), which starts once the migration ran and holds nothing a visitor sent, so they stay when a submission is mailed and goes.

"Nieuw formulier" (`/made-cms/forms/new`) makes a form in three steps:

1. Its name, what it begins with (a question or message, or a registration or request) and in one sentence what the form asks the data for. The confirmation to the visitor gives the name and that sentence.
2. The fields of that start, to read: a name, an e-mail address and a message, or a name, an e-mail address, a phone number and a remark.
3. What happens with a submission: the address it is mailed to, whether the sender gets a confirmation, and a thank-you text or the page of the site a visitor goes to. Without an address the form mails to the default address of the site; a site without one asks for an address.

Nothing is stored before the last step, and the form is a draft: visitors do not see it. The browser asks before an editor leaves the steps with something filled in. The labels of the fields are in the language of the site (`app.locale`), because visitors read them, not in that of the CMS (`MADE_CMS_LOCALE`): a Dutch site sets `APP_LOCALE=nl`. A site in a language the package does not have (`nl_NL` and `nl_BE` too) gets them in its fallback language (`APP_FALLBACK_LOCALE`), as everything visitors read of the package, and in English when the package does not have that one either.

### Forms from the code of the site

A site can set up its forms itself, in a seeder the deploy runs after `migrate`, so a new site starts with its forms and a deploy brings a new form along. `SetUpForm` makes the form once, under the key the code gives, so the seeder is safe to run on every deploy:

```php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Made\CmsPackage\Forms\Actions\SetUpForm;
use Made\CmsPackage\Forms\Data\FieldDefinition;
use Made\CmsPackage\Forms\Data\FormDefinition;
use Made\CmsPackage\Forms\Data\FormSetup;
use Made\CmsPackage\Forms\Enums\FieldKind;

final class FormSeeder extends Seeder
{
    public function run(): void
    {
        SetUpForm::run(new FormSetup(
            key: 'contact',
            definition: new FormDefinition('Contact', fields: [
                new FieldDefinition(FieldKind::ShortText, 'Naam', key: 'naam', required: true, settings: ['content' => 'name']),
                new FieldDefinition(FieldKind::Email, 'E-mailadres', key: 'e-mailadres', required: true),
                new FieldDefinition(FieldKind::LongText, 'Je vraag', key: 'vraag', required: true),
            ], purpose: 'We beantwoorden je vraag binnen twee werkdagen.', mailTo: 'info@example.org'),
            open: true,
        ));
    }
}
```

Run it in the deploy, right after `migrate`, and check the forms with `made-cms:forms`. Let the script stop at the first command that fails (`set -e`), so a form that cannot open stops the deploy:

```bash
php artisan migrate --force
php artisan db:seed --class=FormSeeder --force
php artisan made-cms:forms
```

Call it from `DatabaseSeeder` as well (`$this->call(FormSeeder::class)`), so `migrate:fresh --seed` gives a new development environment its forms, and a test of the site gets them with `$this->seed(FormSeeder::class)`.

Do not set up or change a form in a migration. A migration keeps its date, but runs the code of the version you have: once a later version adds a column to the forms, its migration comes after yours, and `migrate` on a fresh database (a new development environment, CI) stops at a column that is not there yet. A seeder runs after all migrations.

- **Once.** A form with that key that is already there stays as it is, also when an editor changed it: a deploy never overwrites what an editor did. That goes for its state and the keys of its fields too: a draft stays a draft, also when the code asks for `open: true`, and `made-cms:forms` only warns about it. When the site counts on the form, look at the form `SetUpForm` gives back (`$result->form?->state`). Change a form in the CMS, or once with `ChangeForm` in a command of your own. `SetUpForm` says what it did in `FormSetupResult::$outcome`: `Created`, `Existing` or `Removed`.
- **A removed form stays away.** The CMS remembers the keys the code set up (`cms_form_setup_keys`). A form an editor removed does not come back with the next deploy (`Removed`, without a form); to bring it back, set it up under a new key.
- **Open or a draft.** The site chooses with `open`. A form that should open but cannot (no field, no address and no default address, or a visitor sent to a page without a page chosen) throws `FormCannotOpen` and writes nothing, so the deploy stops and the form never goes live as a draft without anyone noticing. A definition the CMS refuses throws `InvalidFormDefinition`, naming the form, the field and what is wrong.
- **A thank-you page.** Without one the visitor reads a message (`thanksMessage`). To send the visitor to a page, give `afterSending: AfterSending::Page` and the id of the destination as `thanksLinkId`: `ResolveLink::run(LinkTarget::page($page->id))?->id`, with a page that is there. An id that is not there fails on the foreign key of the table; a page that is a draft or in the bin is taken, and `made-cms:forms` warns about it: until visitors can open the page, they read the message.
- **Keys.** The key of the form and of each field is what the site finds them by: lowercase letters and digits with a hyphen in between, at most 60 characters. A field without a key gets one from its label.

After a deploy, `made-cms:forms` checks whether every form can take submissions: a line per form with its state, who gets what it takes and what it misses, the submissions that wait for their mail, the keys an editor removed, and whether the mail of the site leaves it: a mailer that is set up and not `log` or `array`, and an address to send from (`MAIL_FROM_ADDRESS`, or the `from` of the mailer). In a `failover` or `roundrobin` every mailer must hand the mail on: with `log` as the last resort, as in the default `config/mail.php` of Laravel, a mail that ends up there counts as sent and the CMS lets the submission go. It ends with exit code 1 when an open form cannot take a submission or the mail of the site does not leave while a form is open, and it never asks anything, so it fits in a deploy script.

`--test-mail` sends one test mail to every address an open form mails to, the way the mail of a submission goes, and ends with exit code 1 when one did not get out. Once the mail server is out of reach or refuses the login, it leaves the other addresses. Without it the command mails nothing.

## Serving pages

Every page lives at an address of the site (`/` for the home page, `/over-ons/team` for a nested one). Serve the pages with one line, as the **last** line of `routes/web.php`:

```php
use Made\CmsPackage\Content\Actions\RenderStrips;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Site\PageHead;

// Blade
Route::madeCms(fn (Page $page) => view('page', ['page' => $page]));

// Inertia (React or Vue)
Route::madeCms(fn (Page $page) => Inertia::render('Page', [
    'meta' => PageHead::of($page)->toArray(),
    'strips' => RenderStrips::run($page)->toArray(),
]));

// or an invokable class of your own
Route::madeCms(ShowPage::class);
```

The macro registers a `GET` route for every address that no route above it claims. It looks up the published page at that address and hands it to your responder, which returns the response in whatever stack the site uses. An address without a page, and a page that is not published, answer 404 to visitors; editors see drafts in the [edit mode](#edit-mode). Render the strips of the page as described in [Rendering strips](#rendering-strips); `$page->strips` holds them only as stored.

- Routes of the site above the line win; routes below it are never reached. A `Route::fallback()` of the site is no longer reached for `GET` requests: an address without a page gets the 404 page of the site.
- It takes the prefix and middleware of a surrounding group: `Route::prefix('nl')->group(fn () => Route::madeCms(...))` serves the pages under `/nl`. Call it on `Route::` directly or inside `->group()`; `Route::middleware('x')->madeCms()` does not work.
- It returns the route without a name, so you can chain `->name('page')` or `->middleware(...)` and use the macro more than once. It works with `php artisan route:cache`.
- The route parameter is called `path`. Call the parameter of your responder anything else (`$page`), or implicit route binding looks the page up by id and answers 404.
- A `POST` to an address without a route answers 405 instead of 404, like any catch-all route.
- Before the pages it serves `sitemap.xml` of its group and, in a group without a prefix, `robots.txt`; see [Sitemap and robots.txt](#sitemap-and-robotstxt).
- Every page has one address. A `GET` or `HEAD` for another form of it (`/Over-Ons`, `/over-ons/`, `//over-ons`) answers a `301` to the canonical address `/over-ons`, under the prefix of the group (`/nl/over-ons`) and with the query string. An address without a page answers 404, unless a [redirect](#redirects) stands there. Laravel's `.htaccess` already redirected a trailing slash on Apache; now nginx and Herd do the same. `/index.php/over-ons` is left to the web server.

The address of a page is in `$page->route->path`. Addresses live in their own table (`cms_routes`), unique across the site; a page that is not published keeps its address. An address is lowercase, without a trailing slash: `/Over-Ons/` redirects to `/over-ons`. Store a path through `PagePath::fromString($path)->value`, so it matches what visitors ask for. Find the page a visitor sees with `FindPublishedPage::run(PagePath::fromString('/over-ons'))`, or query with `Page::query()->published()->atPath(PagePath::fromString('/over-ons'))`. `FindPage::run($path)` finds the page at an address whatever its status. `PagePath::fromString()` refuses an address with a control character (a NUL byte) or bytes that are no UTF-8 with `InvalidPagePath`; `Route::madeCms()` answers it with a 404 without looking it up.

### Edit mode

The CMS edits a page with the site in an iframe on the same origin, at the address of the page with `?made-cms=edit`. For a logged-in editor who opens the screen of the page (the pages screen, or the news screen for an [article](#news)), the same route then serves the edit mode:

- your responder gets the page whatever its status, so also a page that was never published;
- `RenderStrips::run($page)` and `<x-made-cms::strips>` render the working copy: the draft, or the published strips when there is no draft. Hidden strips stay out;
- the response is sent with `Cache-Control: no-store, private`, `X-Frame-Options: SAMEORIGIN` and `X-Robots-Tag: noindex, nofollow`, and gets no launcher, because the CMS has a bar of its own.

`?made-cms=preview` serves the same outside the frame: "Voorvertoning" in the edit shell opens the page with its draft in a tab of its own, without anything of the CMS on it. A link on that page leads to what visitors see.

For a visitor, a guest or any other value the parameter changes nothing: a draft still answers 404. Your responder needs no code for the edit mode, but keep in mind:

- The macro has to sit in the `web` group: without the session the editor is unknown and the parameter is ignored.
- In the edit mode `$page->status` can be a draft and `$page->published_at` can be `null`; a view that prints the date must cope with that.
- A link to a page that is not published renders as `null` in the edit mode too, as it does for visitors.
- The page has to be allowed in a frame of the same origin. The edit mode sets its headers inside the route, so headers from middleware in the `web` group, the global middleware or the web server come on top of them. If the site sends `X-Frame-Options`, use `SAMEORIGIN` instead of `DENY`. With a Content Security Policy, allow `frame-ancestors 'self'` instead of `'none'`. For the public site both are as safe as forbidding every frame, because only the site itself can frame it.
- Do not let a full-page cache (a CDN rule, `spatie/laravel-responsecache`) store or serve responses with `?made-cms=edit` or `?made-cms=preview`. Cache headers chained on the route itself (`Route::madeCms(...)->middleware('cache.headers:…')`) are replaced by the edit mode.

### Edit shell

On a page served by `Route::madeCms()`, the edit bar of a logged-in editor who opens the pages screen links to "Bewerken": the edit shell of the CMS at `/made-cms/pages/{page}/edit` (route `made-cms-package.pages.edit`). It shows the page in the edit mode in a frame, with a bar on top and a side panel on the right. Every element with `data-cms-strip` gets an outline with the name of its strip type and its number of fields; clicking one chooses that strip, also after the frame reloads. The outlines sit in a shadow root of their own, so the css of the site needs nothing for them.

The bar has two ways out. "‹ Pagina's" goes back to the page in the pages screen. "Bewerken stoppen" goes to the page as visitors see it (its address without `?made-cms`, with the edit bar of the site and its "Bewerken"), or to the pages screen when visitors do not see the page. Both are plain links and both wait until the side panel has stored what it holds; when storing fails the editor stays, with the strip that failed chosen and the reason under the bar. With a draft that changes something, "Bewerken stoppen" asks first: "Stoppen zonder publiceren" keeps the draft, "Publiceren" publishes it and goes to the site. Leaving never publishes anything by itself.

- A visible strip of the page whose view has no `data-cms-strip` on its root cannot be chosen; the shell warns in the browser console which strip and strip type it is.
- A visible strip without an element with its anchor as `id` gets a warning in the browser console too: a [link to that strip](#links-to-a-strip) would land at the top of the page.
- Strips that the site renders in the browser after the page loaded (React or Vue without SSR) get their outline as soon as they appear.
- Links and forms of the site do nothing inside the frame, so the frame stays on the page in the edit mode.
- A field marked with [`data-cms-field`](#the-data-cms-attributes) changes on the site while the editor types; anything else shows once the draft is saved and the frame reloads at the same scroll position, with the same strip chosen.
- Clicking a field on the site opens it in the side panel with the focus in it, inside its item when it lies in a list. The tab with the name of the strip only chooses the strip.
- A field that [shows for a choice](#fields-that-show-for-a-choice) appears and disappears in the side panel as soon as the editor changes that choice; the panel keeps what was typed in it while the page is open, the server wipes it when the strip is saved.
- An `Image` field is a media element: the photo with its extension, focal point and an amber dot when it has no alt text, its name, "1920 × 1080 · 412 kB · uit map Teams" and its alt text; "Nog geen afbeelding" without one, or that its file is no longer in Media. "Kiezen uit media" opens the picker with the images of the media library (see [Choosing from the library](#choosing-from-the-library)); "Uploaden" opens the upload field below it for one photo, which goes into the folder the editor opened last in the picker ("Alle bestanden" until then) and is the value of the field as soon as it is in; the editor gives it its alt text right there. "Bijsnijden" opens the crop step for the photo (see [Cropping](#cropping)); it changes the file, so the photo changes on every page and the frame reloads, while the field keeps its value. "×" takes the photo out of the field, the file stays in Media.
- A `File` field is a media element too: the document or video with its type, its name, "1,2 MB · uit map Teams" and its description, on paper for a document; "Nog geen bestand" without one, or that its file is no longer in Media or does not fit the field. "Kiezen uit media" opens the picker with only the kinds of the field, "Uploaden" the upload field of one file of those kinds, which asks its description; "×" takes the file out of the field.
- While a photo travels, "Annuleren" stops it. An upload runs on while the editor works on another strip; a line at the foot of the side panel says how it goes, that the photo is in, or that it failed with a button to that field. "Publiceren" waits for a photo that is still on its way.

The bar shows whether the page is live and what its draft changes:

- "Concept · 2 wijzigingen" counts the strips the draft adds, changes (fields or visibility), removes or moves compared to the published page (`CompareDraft`). One strip dragged to another place is one change; a field left out counts as its default. Without changes it says "Geen wijzigingen", or "Nog niet gepubliceerd" for a page that never went live.
- "Publiceren" first saves what the side panel still holds, then puts the draft live (`PublishPage`) and reloads the frame. When a strip breaks its definition, for instance after a new required field, nothing is published: the bar names the strip with its first message and the panel shows the errors at its fields.
- "Concept weggooien" appears once the draft changes something. It asks to confirm, throws the draft away (`DiscardDraft`) and reloads the shell with the published strips.
- "Voorvertoning" opens the page with `?made-cms=preview` in a new tab.
- Every editor who opens the pages screen may publish and discard.

Without a chosen strip the side panel shows the opbouw of the page: every strip in its order, with the name of its strip type, a few words of its content (the first field with text, else the titles of the items of a list, `StripType::summary()`) and its number of fields. Editors build the page freely from the strip types of the site:

- "+ Strook toevoegen" at the end, or "+ Strook hiertussen" between two strips, opens the catalogue: every strip type with its `label()`, its `description()`, its number of fields and its picture (`preview()`), under a heading per category (`category()`) and by label within it, with a search field once the site has 10 types or more. The search finds a type by its name, its explanation or its category, whatever the capitals and accents, and says how many it found; from 20 types in 4 categories a row of the categories jumps to each. One click places a new strip of that type with its defaults (`AddStrip`); the frame reloads with the new strip chosen and its fields open, and a note names the required fields that are still empty. Publishing waits for those.
- A strip moves by dragging its grip, by focusing the grip and pressing ↑ or ↓ (Enter drops it, Escape puts it back) or with the arrows next to its name once it is chosen (`MoveStrip`). The frame reloads with the strips in their new order.
- "Strook verwijderen" under the fields of a chosen strip takes it off the page without asking (`RemoveStrip`). A notice at the top of the opbouw puts it back with "Ongedaan maken": the same strip with its content, in its place (`RestoreStrip`), so the bar counts nothing for it. What the editor typed in it is saved before it goes. The notices stay until the strip is put back, the draft is published or thrown away.
- A hidden strip stays in the opbouw with "Verborgen"; "Bewerken" chooses it, also when it is not on the site.
- A strip of a type that is no longer in the catalogue stays in the opbouw as "Niet op de site": its content is kept, it cannot be chosen or moved and it can only be removed.
- "Strook 2 van 6", in the panel and on the outlines in the frame, is the place of a strip in the opbouw: hidden strips and strips of a type the site no longer has count too.

An editor who opens Meta-overzicht (the SEO specialist and the admin) switches with a tab between the opbouw and "Koppen": every heading of the page as the frame shows it, in order and indented by level, so it also sees the headings of the layout and of a site that renders in the browser.

- A heading of a field of a strip shows the name of the strip ("Kaarten › Kaarten" in a list) and opens that field, in its item when it lies in a list; "← Koppen" goes back. A heading field at "Geen kop" is listed as `span`, so it can become a heading again.
- A sub-heading in a `RichText` with `->headings()` shows the name of the strip too and opens the text with the caret at the start of that heading. A skipped level there asks to choose another kind of heading in the text, or to lower the heading before it.
- A heading the site or a strip view prints itself is fixed ("vast in de site", "vast in de strook"): it is listed dimmed and cannot be clicked. A `span` of the site is never listed.
- A heading with a style that differs from its level says so after its text, "als H3", from the `data-heading-style` the site prints: the badge, the indentation and the signals stay on the level, the element search engines read.
- A heading the site hides with css stays in the list with "niet zichtbaar op het scherm" and counts in the signals, because search engines read it. A hidden strip is not on the site, so its headings are not listed.
- Above the list the overview signals a page without an H1, more than one H1, a skipped level (an H4 right after an H2) and an empty heading (an h1–h6 without a text; a `Heading` field without a text renders nothing). A signal on a fixed heading asks to have the developer of the site change it.
- The overview follows the frame: after a level is chosen the frame reloads and the list follows.

Choosing a strip shows its fields, built from its strip type, with the values of the draft:

| Field | Control |
|---|---|
| `Text` | One line. With `->emphasis()`, a line below it says how to give a word emphasis: "Zet een woord tussen sterretjes voor nadruk, zoals \*handen\*." |
| `LongText` | A text area, with "Vergroten" beside its name. |
| `RichText` | A text with a fixed toolbar: "Vet", "Nadruk", "Link" (the picker of a `Link`), "Opsomming" and "Genummerde lijst", with `->headings()` first the kind of text ("Alinea", "Tussenkop"), with `->tables()` also "Tabel", and "Vergroten" beside its name. "Nadruk" makes an `<em>` (Ctrl/Cmd+I) and says the site decides how it looks. Pasted text arrives without its markup, except a table in a field that takes tables and a heading in a field with sub-headings; the package cleans the HTML again when it stores it. |
| `Link` | A button that names the destination, its kind and how it opens, and opens the picker "Waar gaat de link heen?": a page of the site (the tree, with a search), an article of the collection (newest first, with a search), an address on another site, an email with a subject, a phone number or a document of the media library ("Bestand uit Media": newest first, with a search, and "Uploaden" when the library takes documents, which chooses the new document at once). For an address, an email, a phone number or a document it says on which other pages the destination stands, and for a checked address what the nightly check found. The editor chooses for this place whether the link opens in a new tab and, for an address, its rel; "Terug naar de standaard" follows the destination again. A chosen page, or the exact address of a page, is stored as that page and follows it when its address changes. The cross beside the button takes the link away. |
| `Button` | Its text, and below it the button of its link, as for a `Link`. |
| `Heading` | Its text, with its level next to its name. An editor who opens Meta-overzicht (the SEO specialist and the admin) chooses the level from the levels of the field, each with what it means; anyone else sees the level as a label, and saving keeps it for them. With `->styles()` a second pill, "Opmaak H2", stands next to the level: every editor chooses the style from its list, each with how it looks, and the frame reloads with the new look. With `->emphasis()` the line about emphasis stands below its text, as for a `Text`. |
| `Choice` | A select with the options in their order; "Geen keuze" when the field is not required. |
| `Number` | One input for a whole number, with its prefix and suffix beside it. A phone shows its keyboard for numbers when `min()` is 0 or more; that keyboard has no minus sign. |
| `Money` | One input for an amount ("1850" or "1850,50"), with its prefix and suffix beside it, and the keyboard for numbers when `min()` is 0 or more. The title of an item writes the amount as the CMS does: "€ 1.850,50 per jaar". |
| `Items` | A row per item with its title (the first field that has a value, without the asterisks of its emphasis), a grip and "Bewerken". The grip drags the item, or moves it with the arrow keys. "Bewerken" opens the item with a breadcrumb ("← Hero / Knoppen / Lid worden"); adding stops at `max()`, removing at `min()`. |

- Every change is saved as the draft: a moment after the editor stops typing, when a field loses focus, when another strip is chosen and with "Opslaan als concept". The panel always sends every field of the strip to `UpdateStrip`. A field with [`data-cms-field`](#the-data-cms-attributes) already shows on the site while the editor types; for any other change the frame reloads at the same scroll position. Visitors keep seeing the published version until the page is published.
- A value the strip type refuses is not saved. Its message appears under the field once the editor leaves it (or presses "Opslaan als concept"), and the panel says how many fields still need a fix. The shell warns before it is closed with changes that were not saved.
- "Vergroten" opens a `LongText` or `RichText` in a large window over the shell, with the name of the field and its place ("Kaarten › Item 2") at the top and the text about seventy characters wide over the height of the screen; on a phone it takes the screen. It is the same field, not a copy: it saves, the site follows and its message shows as in the panel. "Klaar", the cross, Escape or a click beside the window close it, which counts as leaving the field, and the focus goes back to "Vergroten".
- In a `RichText` with `->headings()`, the first button of the toolbar shows the kind of text the caret is in and opens a list to choose another: "Alinea", "Tussenkop" for the first level the field takes and "Kleine tussenkop" for each next one, each with its level. It works on every paragraph of the selection, also with the keyboard and in the large window, and the undo of the browser takes it back. A list or a table holds plain text only: there the button is off and says "Alinea", and "Opsomming" or "Genummerde lijst" in a sub-heading makes it a paragraph first. A pasted heading becomes the nearest sub-heading the field takes, outside a list and a table.
- "Link" in the toolbar of a `RichText` opens the picker of a link. The selected words become the link; without a selection the title of the destination does. While the caret is in a link, a line below the toolbar says where it goes and how it opens: "Wijzigen" opens the picker with that destination, "Weghalen" takes the link away and keeps its words. A link to a page that is gone for good has a dashed line. Closing the picker puts the caret or the selection back, also in the large window and in a table.
- In a `RichText` with `->tables()`, "Tabel" inserts a table with a header row, two rows and three columns, with the caret in its first cell. While the caret is in a table, a line below the toolbar adds a row above or below it and a column left or right of it, removes the row or the column, turns the header row on or off ("Kopregel") and removes the table. Tab and Shift+Tab go from cell to cell and leave the table at its first and last cell; Enter goes to the cell below, and from the last row to the text below the table. There is always a line above and below a table to type on. A table pasted from a spreadsheet, a word processor or another site stays a table; pasting in a cell gives its words. A wide table scrolls sideways in the panel; the large window gives it the most room.
- "Strook zichtbaar op de site" shows or hides the strip (`SetStripVisibility`). A hidden strip is not on the site in the edit mode either; the opbouw lists it so the editor can choose it and show it again.
- "Ongedaan maken" takes the last saved change of the chosen strip back, one step per click: its fields or its visibility. Something typed and not saved yet goes back to what is stored. The steps last as long as the shell is open.
- The panel, the opbouw and the bar talk JSON, under the same `Screen::Pages` access as the shell. The host adds nothing for them.

| Endpoint | Route `made-cms-package.…` | Does |
|---|---|---|
| `GET /made-cms/pages/{page}/strips` | `pages.strips.index` | The strips of the working copy in their stored order, with their counts. |
| `POST /made-cms/pages/{page}/strips` | `pages.strips.store` | Adds a strip: `{type, position}`. |
| `GET`/`PUT …/strips/{strip}` | `pages.strips.show`, `.update` | The fields and values of a strip; saves every field: `{values}`. |
| `PUT …/strips/{strip}/visibility` | `pages.strips.visibility` | Shows or hides a strip: `{visible}`. |
| `PUT …/strips/{strip}/position` | `pages.strips.position` | Moves a strip: `{position}`, its place counted from 0. |
| `DELETE …/strips/{strip}` | `pages.strips.destroy` | Removes a strip and answers it as it was stored. |
| `POST …/strips/{strip}/restore` | `pages.strips.restore` | Puts a removed strip back: `{type, visible, values, position}`. |
| `GET`/`DELETE /made-cms/pages/{page}/draft` | `pages.draft.show`, `.destroy` | The state of the draft; throws it away. |
| `POST /made-cms/pages/{page}/publish` | `pages.publish` | Puts the draft live. |

  A position is the place of a strip among all strips of the draft, also hidden ones and strips of a type that left the catalogue. Every answer of the strip endpoints that changes the order holds the whole list again.


## Page meta

Every page has a title and a description in Google, edited in the card "Hoe Google hem ziet" on its screen in the CMS, and two switches: "Staat in de sitemap" and "Mag Google hem tonen". The card "Hoe je link gedeeld wordt" below it gives the page the image a shared link shows in WhatsApp, LinkedIn or Facebook. They hold for the site at once: they are no part of the draft. Print them in the `<head>` of your layout.

```blade
{{-- resources/views/page.blade.php --}}
<head>
    <meta charset="utf-8">
    <x-made-cms::meta :page="$page" />
</head>
```

```html
<title>Onze teams · Voorbeeldclub</title>
<meta name="description" content="Van de jeugd tot de eredivisie.">
<link rel="canonical" href="https://example.org/teams">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Voorbeeldclub">
<meta property="og:title" content="Onze teams · Voorbeeldclub">
<meta property="og:description" content="Van de jeugd tot de eredivisie.">
<meta property="og:url" content="https://example.org/teams">
<meta property="og:image" content="https://example.org/storage/media/01jbx3m5zq8w2p4r6t8v0x2z4b/wedstrijdfoto.webp">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="Spelers van het eerste team na de winst">
<meta name="twitter:card" content="summary_large_image">
<meta name="made-cms:page" content="Onze teams">
```

An article is an article to Google and an app: it gets `og:type` `article`, the moments it appeared and was last published, its category and a block of structured data (a schema.org `Article`), which Google reads for the date and the author in its results.

```html
<meta name="robots" content="max-image-preview:large">
<meta property="og:type" content="article">
<meta property="article:published_time" content="2026-10-15T10:12:00+02:00">
<meta property="article:modified_time" content="2026-10-20T08:30:00+02:00">
<meta property="article:section" content="Jeugd">
<script type="application/ld+json">{"@context":"https://schema.org","@type":"Article","headline":"De open dag","image":["https://example.org/storage/media/01jbx3m5zq8w2p4r6t8v0x2z4b/open-dag.webp"],"datePublished":"2026-10-15T10:12:00+02:00","dateModified":"2026-10-20T08:30:00+02:00","author":[{"@type":"Person","name":"Muriël de Graaf"}],"publisher":{"@type":"Organization","name":"Voorbeeldclub"},"mainEntityOfPage":"https://example.org/nieuws/open-dag"}</script>
```

With Inertia, hand `PageHead::of($page)->toArray()` to the page as a prop (see [Serving pages](#serving-pages)): `{title, description, canonical, indexable, image, site_name, type, robots, article, structured_data}`, with `image` as `{url, width, height, alt}` or `null`, `type` `website` or `article`, `robots` the content of the robots tag or `null`, and for an article `article` as `{published_time, modified_time, section, author}` and `structured_data` as the block of structured data (both `null` for a page of the tree). `DescribePageMeta::run($page)->toArray()` gives the first six alone, as before. Print it with the `<Head>` of Inertia:

```tsx
<Head>
  <title>{meta.title}</title>
  {meta.description && <meta name="description" content={meta.description} />}
  {meta.canonical && <link rel="canonical" href={meta.canonical} />}
  {meta.robots && <meta name="robots" content={meta.robots} />}
  <meta property="og:type" content={meta.type} />
  {meta.site_name && <meta property="og:site_name" content={meta.site_name} />}
  <meta property="og:title" content={meta.title} />
  {meta.description && <meta property="og:description" content={meta.description} />}
  {meta.canonical && <meta property="og:url" content={meta.canonical} />}
  {meta.image && <meta property="og:image" content={meta.image.url} />}
  {meta.image?.width && meta.image?.height && <meta property="og:image:width" content={String(meta.image.width)} />}
  {meta.image?.width && meta.image?.height && <meta property="og:image:height" content={String(meta.image.height)} />}
  {meta.image?.alt && <meta property="og:image:alt" content={meta.image.alt} />}
  {meta.article?.published_time && <meta property="article:published_time" content={meta.article.published_time} />}
  {meta.article?.modified_time && <meta property="article:modified_time" content={meta.article.modified_time} />}
  {meta.article?.section && <meta property="article:section" content={meta.article.section} />}
  <meta name="twitter:card" content={meta.image ? 'summary_large_image' : 'summary'} />
</Head>
```

```vue
<Head>
  <title>{{ meta.title }}</title>
  <meta v-if="meta.description" name="description" :content="meta.description" />
  <link v-if="meta.canonical" rel="canonical" :href="meta.canonical" />
  <meta v-if="meta.robots" name="robots" :content="meta.robots" />
  <meta property="og:type" :content="meta.type" />
  <meta v-if="meta.site_name" property="og:site_name" :content="meta.site_name" />
  <meta property="og:title" :content="meta.title" />
  <meta v-if="meta.description" property="og:description" :content="meta.description" />
  <meta v-if="meta.canonical" property="og:url" :content="meta.canonical" />
  <template v-if="meta.image">
    <meta property="og:image" :content="meta.image.url" />
    <meta v-if="meta.image.width && meta.image.height" property="og:image:width" :content="String(meta.image.width)" />
    <meta v-if="meta.image.width && meta.image.height" property="og:image:height" :content="String(meta.image.height)" />
    <meta v-if="meta.image.alt" property="og:image:alt" :content="meta.image.alt" />
  </template>
  <template v-if="meta.article">
    <meta v-if="meta.article.published_time" property="article:published_time" :content="meta.article.published_time" />
    <meta v-if="meta.article.modified_time" property="article:modified_time" :content="meta.article.modified_time" />
    <meta v-if="meta.article.section" property="article:section" :content="meta.article.section" />
  </template>
  <meta name="twitter:card" :content="meta.image ? 'summary_large_image' : 'summary'" />
</Head>
```

The apps that show a shared link (WhatsApp, LinkedIn, Facebook) read the HTML the server sends and run no JavaScript. An Inertia site without server-side rendering prints the tags in its root Blade view instead, from `$page['props']['meta']`, or they never reach those apps. Print the structured data there too, with `@json`, which escapes what could close the script:

```blade
@if ($page['props']['meta']['structured_data'] ?? null)
    <script type="application/ld+json">@json($page['props']['meta']['structured_data'])</script>
@endif
```

- A title of its own is the whole title: nothing is added after it. Without one the title is the name of the page and the name of the site (`app.name`), "Onze teams · Voorbeeldclub", and for the home page the name of the site alone.
- Without a description there is no description tag, and Google takes a piece of the page itself. An article without one of its own gets its summary, else the opening of its text (at most 155 characters), as the list of the site shows it (`MakeGoogleDescription::run($page)`).
- The canonical address is absolute, from `app.url` and never from the Host of the request, so `http://`, `www.` and any other address the site answers on lead Google to the same one. Set `app.url` to the address the site should be found at. Under a route group with a prefix it keeps the prefix (`https://example.org/nl/over-ons`); `DescribePageMeta` knows the prefix only for the page the request serves.
- "Mag Google hem tonen" off writes `<meta name="robots" content="noindex">`: the page stays reachable, but leaves the search results. A page hidden from visitors gets noindex too, whatever that switch says; the switch counts again once the page is shown. The edit mode sends `X-Robots-Tag: noindex, nofollow` on top of that for every page. "Staat in de sitemap" off keeps the page out of the [sitemap](#sitemap-and-robotstxt).
- A shared link takes the title and the description in Google (`og:title`, `og:description`), so the editor fills in nothing twice, and the canonical address (`og:url`). A page Google may not show gets the tags too: sharing is apart from search.
- The image of a shared link (`og:image`) is the share image of the page: the photo the site shows (never its thumbnail or its original), at an address absolute from the url of the media disk or `app.url`, with its size and its alt text from the media library. A page without one of its own takes the default image of the site from config (`meta.share_image`), an article its photo first; without either a link is shared without an image (`twitter:card` `summary`). A file that is gone, no image or an svg (apps show no svg with a link) gives the next one, never an error. `DescribeShareImage::run($page)` gives where the image comes from (`ShareImageDescription`: the file, why it cannot be shared, the image of its own, the photo of an article and the default; `shown()` the one a link shows).
- The size is the photo as the media library scaled it, without a crop of its own for sharing: apps show 1200 × 630 (1,91 : 1) best and cut another shape in the middle. Crop the photo in the media library to choose what stays; that changes it on every page that uses it. The photos are WebP, which the large apps show; an older reader of links may not.
- An article tells when it appeared (`article:published_time`, `datePublished`) and was last published (`article:modified_time`, `dateModified`), in `app.timezone`, and its category (`article:section`); an article that never appeared has no moments. The structured data names the author only while visitors see the name, and the site (`app.name`) as publisher; its headline is the title without the asterisks of emphasis, at most 110 characters. `max-image-preview:large` lets Google show its photo large. A page of the tree keeps `og:type` `website` and no robots tag while Google may show it.
- A later page of the overview (`/nieuws?page=2`) and a category (`/nieuws?categorie=jeugd`) keep the canonical address and the title of the overview page: Google finds each article at its own address.
- The component also names the page in the edit bar (`<meta name="made-cms:page">`), so the bar keeps the name of the page when its title in Google says something else.

```php
// config/made-cms-package.php
'meta' => [
    'share_image' => [
        'url' => env('MADE_CMS_SHARE_IMAGE'), // https://… or /images/share.jpg from the root of the site
        'width' => 1200,
        'height' => 630,
        'alt' => 'Het clubhuis van Voorbeeldclub',
    ],
],
```

## Meta-overzicht

The Meta-overzicht at `/made-cms/meta-tags` is where the SEO specialist (and the admin) works through the titles and descriptions of every page in Google at once. It lists every page in the order of the menu with two bars, for the title Google shows (its own, or "{name} · {site}" without one) against 60 characters and for the description against 155: red when it is missing or too long, amber above nine tenths of the limit. The filters "zonder omschrijving", "te lang" and "in orde" count only the pages Google shows (published, indexable, not hidden), the same pages the attention points count; "Alle pagina's" adds the others with why Google does not show them.

The articles of a collection come after the pages, newest first, each named after its collection ("Nieuws › De open dag"); an article without a description of its own is measured by the one Google gets, its summary or else the opening of its text, which the panel shows as the placeholder. Once the site has articles, a choice above the filters ("Alles · 6 pagina’s · 3 berichten") narrows the list, the filters and the round to the pages or the articles (`?soort=paginas` or `?soort=berichten`). Who opens the Meta-overzicht changes the title and the description of an article here without opening the news.

"Werk de n punten af" opens the pages that need work one by one beside the list, in the order of the menu: what Google shows of it, the title and the description with bars that follow the typing, a description proposed from the text of the page, and "Opslaan en volgende" or "Overslaan". The address holds where the editor is (`?filter=missing&page=12&done=2`), so skipping holds only for this round. Saving puts the title and the description live at once and leaves the switches of the page as they are; the sitemap follows.

```php
use Made\CmsPackage\Content\Actions\MeasurePageMeta;
use Made\CmsPackage\Content\Actions\OpenMetaOverview;
use Made\CmsPackage\Content\Actions\SuggestPageDescription;
use Made\CmsPackage\Content\Data\MetaSearch;
use Made\CmsPackage\Content\Enums\PageKind;

MeasurePageMeta::run($page)->standing();          // MetaStanding::Missing, Long or Ok; null when Google does not show it
OpenMetaOverview::run(new MetaSearch());          // every page and article with its measure, the filter and the page to work on
OpenMetaOverview::run(new MetaSearch(kind: PageKind::Article)); // only the articles
SuggestPageDescription::run($page)?->text;        // "We trainen op dinsdag en donderdag in Mountain Network."
```

The proposal takes the first whole sentences, up to 155 characters, of the first long text or rich text a visitor sees on the page (never the draft), and proposes nothing below 30 characters. It comes from sources (`Content\Suggestions\DescriptionSource`, listed in `DescriptionSources`), so a source of its own, such as an AI, can join later; a proposal that does not fit is passed by.

## Alt-teksten

Alt-teksten at `/made-cms/alt-texts` is where the SEO specialist (and the admin) works through the alt texts of the images, one by one. The images on the most pages come first, then by their first page in the order of the menu (an article right after the page that lists the articles, named "Nieuws › De open dag"); the images on no page come last. Beside the photo it shows the pages it is on and the text around it on its first page; the panel holds the alt text with a meter against 125 characters (longer is amber, a screen reader reads it all; more than 255 is refused), a proposal from the name of the file, and "Deze afbeelding is decoratief" for a mood picture or a pattern. Saving holds on every page the image is on at once, the published ones too.

The rounds are filters: "zonder alt-tekst", "met alleen de bestandsnaam" (an alt text that looks like the name of the file: no spaces, and the same slug as its name, such as `IMG_4821.jpg` for `img-4821`), and once nothing is left "met alt-tekst", "decoratief" and "Alle afbeeldingen" to look over. The address holds where the editor is (`?filter=missing&file=12&done=2`). A screen that misses an alt text sends the editor here for whoever opens Alt-teksten, else to Media.

```php
use Made\CmsPackage\Content\Actions\MarkImageDecorative;
use Made\CmsPackage\Content\Actions\MeasureAltText;
use Made\CmsPackage\Content\Actions\SuggestAltText;
use Made\CmsPackage\Content\Actions\UnmarkImageDecorative;

MeasureAltText::run($media);          // AltStanding::Missing, FileName, Described or Decorative
SuggestAltText::run($media)?->text;   // "Teamfoto zomer 1.", null for "img-4821"
MarkImageDecorative::run($media);     // renders with alt="", counts nowhere as without an alt text
UnmarkImageDecorative::run($media);   // an image without an alt text again
```

The proposal comes from sources (`Content\Suggestions\AltTextSource`, listed in `AltTextSources`): the package proposes the words of the file name without what a camera or a phone puts in it, and nothing for a name that says nothing. A source of its own, such as an AI, can join later.

## Sitemap and robots.txt

`Route::madeCms()` serves the sitemap and robots.txt of the site as well, so there is nothing to set up. **Delete `public/sitemap.xml` and `public/robots.txt`**: the web server serves those files before Laravel, so robots would never read the ones of the CMS. `CheckPublicSiteFiles::run()` tells whether they are still there.

- `/sitemap.xml` lists every published page and article visitors see whose "Mag Google hem tonen" and "Staat in de sitemap" are on, at its canonical address (absolute from `app.url`, with the prefix of the route group), with `lastmod` the moment it was last published. A page under a hidden page is listed when its own switches say so, as its meta does. The answer is `application/xml; charset=UTF-8` with `Last-Modified`; a robot that has it already gets a 304.
- The sitemap is stored (`cms_sitemaps`, the last 10 of each route group), so it survives a deploy and every server serves the same one. It is built again after every change of a page that can change it, once the answer is sent (Laravel's `defer()`), and at the first request when there is none yet. After an import that did not go through the Actions of the CMS, run `php artisan made-cms:sitemap`.
- What belongs in it but stays out is stored as an error with its path and reason: a page without an address (`no_address`), a page a rule of robots.txt for `*` or Googlebot keeps away (`blocked`), and the addresses after the 50,000 or 50 MB Google reads in one sitemap (`full`).
- `/robots.txt` lets every robot in and names the sitemap of every route group at the bottom. Add rules of your own in config, per user agent, with `*` and `$` as Google reads them:

```php
// config/made-cms-package.php
'sitemap' => [
    'robots' => [
        '*' => ['/api/'],
        'Googlebot' => ['/zoeken$'],
    ],
],
```

```
User-agent: *
# Ingesteld door de developer
Disallow: /api/

User-agent: Googlebot
# Ingesteld door de developer
Disallow: /zoeken$

Sitemap: https://example.org/sitemap.xml
```

- The SEO specialist adds Disallow rules of their own in the screen Sitemap ("Wat zoekmachines overslaan"). They come under those of the developer, with `# Ingesteld in het CMS`, and robots.txt and the sitemap follow at once. The CMS refuses a rule for every robot or for Googlebot that would keep Google away from the whole site, from a page of the site (in any status) or from `sitemap.xml` and `robots.txt`; a rule for another robot, such as `GPTBot` with `/`, may keep that robot away from everything. A rule of the developer that would be refused shows as a warning on the screen.
- Keep a page out of Google with its own switch ("Mag Google hem tonen", noindex), never with a Disallow: Google has to read a page to see its noindex.
- In a route group with a prefix the sitemap lives under the prefix (`/nl/sitemap.xml`, one per group), but robots.txt does not: robots only read the one at the root. A site that serves its pages only under a prefix serves its own `robots.txt` at the root, with a `Sitemap:` line for `https://…/nl/sitemap.xml`.
- A route of the site for `sitemap.xml` or `robots.txt` above `Route::madeCms()` stays the site's own.
- The articles of a collection come with the pages. Another source of addresses implements `Content\Sitemap\SitemapSource`; the package binds the sources in `SitemapSources`.

## Sitemap screen

The screen Sitemap at `/made-cms/sitemap` (the admin and the SEO specialist) shows what Google gets, without data of Google itself:

- **How it stands:** the addresses in the sitemap with when and why it was made ("Gemaakt vandaag, 11:20, bij het publiceren van Home"), the published pages kept out on purpose (hidden, noindex or unticked), and when Googlebot last fetched the sitemap, counted by the CMS itself (see [Address hits](#address-hits)). Without a fetch it says since when it counts and how often Googlebot did come to pages.
- **The file itself:** how it starts, what belongs in it but is left out (no address, blocked by robots.txt, past 50,000 addresses), and "Opnieuw genereren", which makes the sitemap of every route group again by hand.
- **Warnings:** a `public/sitemap.xml` or a `public/robots.txt` without the `Sitemap:` line of the CMS goes before the files of the CMS, and a rule of the developer keeps Google away from a page; the screen says so when it opens, with an instruction for the developer to copy.
- **What search engines skip:** the rules of robots.txt, the developer's fixed and your own with "Weghalen", a form to add one and robots.txt as robots read it (see [Sitemap and robots.txt](#sitemap-and-robotstxt)). It shows only when a route group at the root serves robots.txt.
- **What is on it:** every page in the order of the menu, with its last publication and why it is in the sitemap or not, then the articles of each collection as a group of their own ("Nieuwsberichten"), newest first. The switch "in sitemap" saves at once, for an article too, without opening the news; the other reasons (a draft, hidden, noindex, taken off the site) change at the page or the article itself.

A site with more than one route group of `Route::madeCms()` chooses the group at the top (`?groep=nl`).

```php
use Made\CmsPackage\Content\Actions\ListSitemapRows;
use Made\CmsPackage\Content\Actions\UpdatePageMeta;
use Made\CmsPackage\Content\Data\PageMetaChanges;

ListSitemapRows::run('')->rows[0]->standing;                        // SitemapStanding::In, Draft, Hidden, Noindex, Excluded, NoAddress or Blocked
UpdatePageMeta::run($page, PageMetaChanges::sitemap(false, $editorId)); // only the switch; the texts stay
```

## Redirects

A redirect is an address of the site that sends its visitors on: its row in `cms_routes` is the redirect (`Content\Models\Redirect`, morph alias `cms_redirect`), so an address is never a page and a redirect at once. It goes to a destination of [Links](#links), a page or an address, so a redirect to a page follows the page when it moves. Editors manage them on the screen Redirects (see [Redirects screen](#redirects-screen)); the Actions make them too, and so does moving or deleting a page.

```php
use Made\CmsPackage\Content\Actions\CreateRedirect;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Data\NewRedirect;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Enums\RedirectType;

CreateRedirect::run(new NewRedirect(PagePath::fromString('/inschrijven'), LinkTarget::page($page->id)));
CreateRedirect::run(new NewRedirect(
    PagePath::fromString('/zomeractie'),
    LinkTarget::from(['url' => 'https://www.example.com']),
    RedirectType::Temporary,
    endsOn: CarbonImmutable::parse('2026-08-31'),   // up to and including this day, in the timezone of the app
));
```

- **Answering.** `Route::madeCms()` serves a page first. Without one, a `GET` or `HEAD` at the address of a redirect gets a `301` (permanent) or `302` (temporary) to its page, through the route the visitor came in by (so `/nl/oud` goes to `/nl/nieuw`), or to its address as typed. The query string of the visitor goes along; a key the destination holds itself keeps the value of the destination. The answer is sent with `Cache-Control: no-cache, private`, so a redirect you change or remove works at once.
- **A 404 instead.** A temporary redirect past its last day, one whose page a visitor cannot open (a draft, in the bin or gone) and one that would send the visitor back to the address they asked for answer 404. A temporary redirect past its last day stays until an editor extends it (`ExtendRedirect`), makes it permanent (`MakeRedirectPermanent`) or removes it (`DeleteRedirect`).
- **Counting.** Every use counts as `redirected` in the [address hits](#address-hits) and moves `last_used_at`, at most once a day. An editor in the edit mode is sent on too, without counting.
- **A page wins.** Creating, renaming, moving and restoring a page takes away a redirect at its new address, and at the new addresses of the pages under it. A copy of a page passes a redirect by.
- **Moving and deleting.** A published page that gets another address leaves a permanent redirect at the address it left, to the page, and so does every published page under it (origin `moved`): `UpdatePage` returns the addresses that send their visitors on now (`$updated->forwarded`). `DeletePage::run($page, $destinationId, $editorId)` leaves one at the address it frees to the page chosen (origin `deleted`) and sends the links and the redirects to the page there as well. `ListPageReferences::run($page)` says what points at a page, `DescribePageRemoval::run($page, ListPages::run())` what removing it asks.
- **Sending a destination on.** `ReplaceLinkDestination::run($from, $to)` sends every place of a destination to another page: the links in the published strips and the drafts of every page, and the redirects to it, except one that would go round in circles or end at a destination that is no page or address (`$replaced->keptRedirects`). It holds at once, without publishing; the destination itself stays for the versions that hold it. "Vervang" on the screen [Links](#links-screen) goes through `ReplaceLink`.
- **Refusals.** `CheckRedirect` refuses with `RedirectRefused` (a `ValidationException` keyed `from`, `to` or `ends_on`, the texts in `redirects.php`) an address that is a page, another redirect or too long, a destination that is the address itself, makes a loop, is an email, a phone number, an anchor or a page that is gone, and a last day that passed.
- **Chains.** A destination on the site that sends its visitors on itself becomes the end of it at once, so a new redirect makes no chain. `TraceRedirect::run($redirect->link)` follows one (it stops at a temporary redirect and at the prefix of a route group); `FlattenRedirect::run($redirect)` points a redirect straight at the end and leaves the others. `AddressOnSite::of('/nl/oud?x=1', app(SitePrefixes::class))` reads an address of the site as the path within its route group.

## Redirects screen

The screen Redirects at `/made-cms/redirects` (the admin, the SEO specialist and the webmaster) starts at the addresses visitors still try:

- **Dead doors.** Every address where visitors found no page in the last 30 days (see [Address hits](#address-hits)), the urgent first (Google knows it, or ten people tried it), with how often and from where, and a proposed destination. The addresses only bots tried (no person, no Google, no Googlebot) are folded away below the list, "12 adressen waar alleen bots kwamen": they count neither on the filter nor in "Wat je nu kunt doen" on the Meta-overzicht, and the panel never opens one by itself, but they open, forward and ignore as any other. "Doorsturen" makes a redirect at once; when it goes to a published page, the links on the site that point exactly at the dead address (live and draft) and the redirects to it go along to that page. "Negeren" moves an address to the ignored ones, which "Terughalen" brings back with the visits it got meanwhile.
- **The proposal** comes from sources, the first with a destination a visitor opens: the history of the address (a page that moved away from an address above it, a page in the bin that had it, an address of the former site), an address bots look for ("negeren"), a published page with the same name (`/contact.html` → `/contact`) or one like it with the same numbers, the published page above it, the home page. A source of its own, such as an AI, can join later (`Content\Suggestions\RedirectTargetSource`, listed in `RedirectTargetSources`).
- **Existing redirects.** Every redirect with its use in 30 days, how it came about (after moving a page, after removing one, the former site) and how it stands (`RedirectStanding`): a chain ("Herstellen" points it straight at the end), a loop, past its last day ("Verleng met een maand", "Maak permanent"), or to a draft, a page in the bin or one that is gone. A redirect is made by hand, changed and removed in its panel; the filters show only the chains or the redirects that do not work.

```php
use Made\CmsPackage\Content\Actions\ForwardNotFoundPath;
use Made\CmsPackage\Content\Actions\ListNotFoundDoors;
use Made\CmsPackage\Content\Actions\OpenRedirectsOverview;
use Made\CmsPackage\Content\Data\ForwardChoice;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Data\RedirectSearch;

OpenRedirectsOverview::run(new RedirectSearch());   // the dead doors, the redirects with their standing, the counts and the panel
ListNotFoundDoors::run();                           // the rated dead doors only: ->doors, and ->botDoors only bots tried
ForwardNotFoundPath::run($door, new ForwardChoice(LinkTarget::from(['url' => '/contact'])), $editorId);
```

## Address hits

The CMS counts the visits of the addresses `Route::madeCms()` answers, so the SEO screens can say what happens on them without Google's data: an address without a page (a dead door, with the 404 a visitor got), `sitemap.xml` and `robots.txt`, a redirect that sent a visitor on, and a page fetched by a crawler. Views of pages by people are not counted.

**What is kept, for the privacy statement of the site:** counts per address, day, outcome and source, nothing else. No ip address, no user agent, no cookie and no moment of a single visit. The user agent and the referrer only decide the source of a visit (Google, another search engine, a link on the site with the address of that page, a link elsewhere, direct, Googlebot or another bot) and are never stored. Next to the counts the CMS keeps the addresses without a page that visitors tried, with when they were first and last seen and whether an editor ignored them.

- Counting happens after the answer is sent (Laravel's `defer()`, also after a 404), so a visitor never waits for it, and a count that fails is reported but never breaks the page.
- An editor in the edit mode or the preview is never counted. A bot that tries addresses adds at most `address_hits.new_paths_per_day` (100) new dead doors a day; after that only the ones the CMS knows are counted.
- At an address bots look for, software the site does not run, the CMS notes no dead door and counts no 404, so it takes no place of those new dead doors either. That is a part of WordPress, a file or folder that starts with a dot and a few tools, anywhere in the address (`/wp-admin`, `/blog/wp-login.php`, `/api/.env`, `/xmlrpc.php`, `/phpmyadmin`, `/cgi-bin`), and `/administrator` at the start; not the uploads of a former WordPress site (`/wp-content/uploads/…`), which other sites may still link to, nor `/.well-known/…`. A redirect or a page at such an address is counted as any other.
- Googlebot is who calls itself so in its user agent: the counts are an indication, not proof.
- `made-cms:prune` removes the counts older than `address_hits.keep_days` (90, at least 30) and the dead doors no one tried since; an ignored address stays. It removes the dead doors at an address bots look for as well, ignored or not, with their counts of a 404: those the CMS noted before it knew them, and those at an address added to `bot_paths` later.
- Add bots and addresses bots look for to the ones the package knows (an address of `bot_paths` counts at the start: the address itself or one under it):

```php
// config/made-cms-package.php
'address_hits' => [
    'keep_days' => 90,
    'new_paths_per_day' => 100,
    'bots' => ['UptimeMonitor'],
    'bot_paths' => ['/joomla'],
],
```

A host that published the config before adds this section to change these values; without it the package uses the values above.

## Rendering strips

The site renders the strips itself, in its own stack; the package hands over the data, ready to render. `RenderStrips::run($page)` gives the strips a visitor sees: the published version (the draft in the [edit mode](#edit-mode)), in the order of the page, without hidden strips and without strips of a type that is no longer in the catalogue. `->toArray()` gives a list in which every strip is its `id`, its `type`, its `anchor` and its rendered fields:

```php
[
    ['id' => '9b1c…', 'type' => 'hero', 'anchor' => 'hero', 'label' => null, 'kop' => ['text' => 'Welkom', 'tag' => 'h1'], 'intro' => '<p>…</p>', 'foto' => ['url' => 'https://…/storage/media/01k9…/teamfoto.webp', 'alt' => 'Het eerste team', 'width' => 1600, 'height' => 1067, 'focal' => ['x' => 0.5, 'y' => 0.5], 'variants' => [['url' => 'https://…/storage/media/01k9…/480w.webp', 'width' => 480, 'height' => 320], /* 960, 1440 */], 'srcset' => 'https://…/480w.webp 480w, …, https://…/teamfoto.webp 1600w'], 'knoppen' => [['tekst' => 'Lid worden', 'gaat_naar' => ['href' => '/lid-worden', 'target' => null, 'rel' => null], 'stijl' => 'primary']]],
    ['id' => '4f0a…', 'type' => 'cards', 'anchor' => 'cards', 'kop' => 'Trainingen', 'kaarten' => [/* … */], 'aantal' => 3],
]
```

Every field of the type is there, also one a [choice hides](#fields-that-show-for-a-choice): that one is `null`, a list `[]`. A field named `id`, `type` or `anchor` never replaces those three; give it another key.

The `anchor` is the part of an address after `#` that lands a visitor on the strip. It is the key of the strip type, with `-2`, `-3` for the second and third strip of that type on the page (`tekst`, `tekst-2`), given once and kept: it stays when the strip moves, gets another summary or another strip comes before it. Put it as the `id` on the root of the view, next to `data-cms-strip`; a [link to the strip](#links-to-a-strip) needs it. Under a header that sticks to the top of the window, give the strips a `scroll-margin-top` of its height, so a visitor who lands on one sees its top.

A link is `{href, target, rel}`: a link to a page has the path of its address in `cms_routes` (`/over-ons`) as its `href`, without the prefix of a surrounding route group (a site under `/nl` puts that in front itself); `target` is `_blank` for a link that opens in a new tab, else `null`, and `rel` holds "noopener" for a new tab and nofollow, sponsored or ugc, else `null` (see [Links](#links)).

### Blade

```blade
{{-- resources/views/page.blade.php --}}
<x-made-cms::strips :page="$page" />
```

The component renders every strip with the view of its strip type, `strips.{key}` (`resources/views/strips/hero.blade.php`) or the name `view()` returns, and passes the strip as `$strip` and the page it is on as `$page` (see [The page a strip is on](#the-page-a-strip-is-on)). Read its values as properties; an unknown name is `null`. Print text escaped and rich text unescaped:

```blade
{{-- resources/views/strips/hero.blade.php --}}
<section data-cms-strip="{{ $strip->id }}" id="{{ $strip->anchor }}">
    <x-made-cms::heading :heading="$strip->kop" field="kop" class="hero__kop" />
    <div data-cms-field="intro">{!! $strip->intro !!}</div>

    @foreach ($strip->knoppen as $knop)
        <x-made-cms::link :link="$knop['gaat_naar']" class="knop">{{ $knop['tekst'] }}</x-made-cms::link>
    @endforeach
</section>
```

`<x-made-cms::link :link="…" field="gaat_naar">` prints a link as `<a href target rel>`, with `data-cms-field` for the edit shell and the attributes of the site, and nothing for a link a visitor cannot open (`null`), so a page never shows a "Lees meer" that goes nowhere; a view that wants the text anyway checks the link itself.

The component looks up the view of every strip before it renders the first one. A missing view throws `MissingStripView`, which names the strip type, its class and the view it looked for.

### React and Vue (Inertia)

Hand `RenderStrips::run($page)->toArray()` to the page as a prop (see [Serving pages](#serving-pages)) and map every `type` to a component of your own:

```tsx
const types = { hero: Hero, cards: Cards };

page.strips.map((s) => { const C = types[s.type]; return <C key={s.id} strip={s} />; });

function Hero({ strip }) {
  const Kop = strip.kop?.tag;

  return (
    <section data-cms-strip={strip.id} id={strip.anchor}>
      {Kop && <Kop data-cms-field="kop" className="hero__kop">{strip.kop.text}</Kop>}
      <div data-cms-field="intro" dangerouslySetInnerHTML={{ __html: strip.intro ?? '' }} />
    </section>
  );
}
```

```vue
<component v-for="s in page.strips" :key="s.id" :is="types[s.type]" :strip="s" />

<!-- Hero.vue -->
<section :data-cms-strip="strip.id" :id="strip.anchor">
  <component v-if="strip.kop" :is="strip.kop.tag" data-cms-field="kop" class="hero__kop">{{ strip.kop.text }}</component>
  <div data-cms-field="intro" v-html="strip.intro" />
</section>
```

### The page a strip is on

Every strip view gets the page it is on as `$page`, next to `$strip`, and a strip type gets it in `withPage()`, so a strip can show where it stands: a breadcrumb in the hero, or the current page marked in a list of pages. It is the page of the route, the same `Page` your responder gets. In the [edit mode](#edit-mode) only the strips are the draft; the name, address and place of the page are saved at once, so the frame shows the same breadcrumb as the site.

Build what depends on the page in `withPage()`, so a Blade view and a React or Vue page get the same data. A breadcrumb holds the pages above, from the top down, and the name of the page itself; a page above that is not published keeps its name but links nowhere:

```php
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Models\Page;

final class ServiceHero extends StripType
{
    public function withPage(array $values, Page $page): array
    {
        $trail = [];

        for ($parent = $page->parent; $parent !== null; $parent = $parent->parent) {
            $trail[] = [
                'titel' => $parent->title,
                'href' => $parent->status === PageStatus::Published ? $parent->route?->path : null,
            ];
        }

        return ['kruimelpad' => array_reverse($trail), 'pagina' => $page->title];
    }
}
```

```blade
{{-- resources/views/strips/dienst-hero.blade.php --}}
<nav aria-label="Kruimelpad">
    @foreach ($strip->kruimelpad as $schakel)
        @if ($schakel['href']) <a href="{{ $schakel['href'] }}">{{ $schakel['titel'] }}</a> @else {{ $schakel['titel'] }} @endif ›
    @endforeach
    <span aria-current="page">{{ $strip->pagina }}</span>
</nav>
```

```tsx
<nav aria-label="Kruimelpad">
  {strip.kruimelpad.map((schakel) => (
    <Fragment key={schakel.titel}>{schakel.href ? <a href={schakel.href}>{schakel.titel}</a> : schakel.titel} › </Fragment>
  ))}
  <span aria-current="page">{strip.pagina}</span>
</nav>
```

```vue
<nav aria-label="Kruimelpad">
  <template v-for="schakel in strip.kruimelpad" :key="schakel.titel">
    <a v-if="schakel.href" :href="schakel.href">{{ schakel.titel }}</a><template v-else>{{ schakel.titel }}</template> ›
  </template>
  <span aria-current="page">{{ strip.pagina }}</span>
</nav>
```

A Blade view can also read the page itself (`{{ $page->title }}`); a React or Vue page only gets what you hand it, so keep it in `withPage()`. The path of a page is its address in `cms_routes`, without the prefix of a surrounding route group, as for links. To mark the current page in a list of pages, compare in `withPage()` (`'huidig' => $dienst->id === $page->id`), not in the view. A site that shared the page with every view itself (`View::share('page', $page)`) can drop that. Without a page, as when you call `$type->render($values)` yourself, the extra data comes from `with()`.

### Headings

A `Heading` field holds the level of the heading next to its text, so the element the site prints follows the value: `h1` to `h6`, or `span` for a text that is no heading for search engines. Editors who open Meta-overzicht choose the level in the side panel while they see the page. Give a heading its look with a class, not with `h2 { … }`, because the level can change while the heading should keep looking the same.

- Blade: `<x-made-cms::heading :heading="$strip->kop" field="kop" class="hero__kop" />` renders `<h1 data-cms-field="kop" class="hero__kop">Welkom</h1>`, with the other attributes you give it and the text escaped, and nothing when the heading has no text. In a list `field` names the field of the item, as `data-cms-field` does: `<x-made-cms::heading :heading="$kaart['titel']" field="titel" class="kaart__titel" />`.
- React: `const Kop = strip.kop?.tag;` and `{Kop && <Kop data-cms-field="kop" className="hero__kop">{strip.kop.text}</Kop>}`.
- Vue: `<component v-if="strip.kop" :is="strip.kop.tag" data-cms-field="kop" class="hero__kop">{{ strip.kop.text }}</component>`.

To let editors choose how a heading looks as well, give the field the styles your design has: `Heading::make('kop')->tag('h1')->styles(['h1', 'h2', 'h3'])->style('h1')`. The style is h1 to h6, apart from the level, so a text can look like an h1 while search engines read an h2, or no heading at all (`span`). Every editor who edits pages chooses the style; only who opens Meta-overzicht chooses the level. The value holds both, `{"text": "Welkom", "tag": "h2", "style": "h1"}`, and the component prints the style as an attribute, so style on it instead of on the element:

- Blade: `<x-made-cms::heading :heading="$strip->kop" field="kop" class="hero__kop" />` renders `<h2 data-cms-field="kop" data-heading-style="h1" class="hero__kop">Welkom</h2>`; style it with `.hero__kop[data-heading-style="h1"] { … }`.
- React and Vue: print the attribute yourself, `data-heading-style={strip.kop.style}` or `:data-heading-style="strip.kop.style"`.

Print `data-heading-style` with every heading that has styles: the edit shell reads it to change the text in place while the editor types, and Koppen to say "H2 als H3". Without it the frame reloads after every save of the strip. A heading stored before you added `styles()` gets the default style, so it keeps the look of the design. Without `styles()` nothing changes: the value stays `{"text", "tag"}` and the editor sees no style.

A heading that was a `Text` switches without a migration: change `Text::make('kop')` into `Heading::make('kop')` with the level the view printed (`->tag('h1')`), and print the heading as above. A stored text counts as that text with the default level until an editor saves the strip; publishing and the count of changes treat both the same.

### Emphasis

A `Text` or `Heading` with `->emphasis()` lets an editor give words emphasis by putting them between asterisks: "Jullie dag in \*vertrouwde\* handen", also more than one piece or inside a word (`Privacy*verklaring*`). The side panel says how, and the edit shell shows the words as an `<em>` while the editor types. The value keeps the asterisks, stored and rendered (they count in the 255 characters), so the view prints the words between them as an `<em>` and escapes the rest:

- Blade: `<x-made-cms::heading :heading="$strip->kop" field="kop" emphasis class="hero__kop" />` for a heading. For a `Text`, put `<x-made-cms::emphasis>` in your own element: `<h2 data-cms-field="kop" class="hero__kop"><x-made-cms::emphasis :text="$strip->kop" /></h2>`. It prints nothing else, no whitespace either, and nothing without a text.
- React: split the text on the pattern below; the words with emphasis land at the odd places.

```tsx
const EMPHASIS = /\*([^\s*](?:[^*]*[^\s*])?)\*/;

function Emphasis({ text }: { text: string }) {
  return <>{text.split(EMPHASIS).map((part, i) => (i % 2 ? <em key={i}>{part}</em> : part))}</>;
}

{Kop && <Kop data-cms-field="kop" className="hero__kop"><Emphasis text={strip.kop.text} /></Kop>}
```

- Vue: `<template v-for="(part, i) in strip.kop.text.split(EMPHASIS)" :key="i"><em v-if="i % 2">{{ part }}</em><template v-else>{{ part }}</template></template>` inside the element of the field.

A `RichText` gives emphasis without asterisks: "Nadruk" in its toolbar (Ctrl/Cmd+I) makes an `<em>` in its HTML. The button does not say italic, because the site decides how emphasis looks: style it through the class of the strip (`.tekst em`).

The words between asterisks start and end with a character that is no space or asterisk, so an asterisk without a partner, `2 * 3 * 4` or `* a *` stays an asterisk; without `->emphasis()` every asterisk is text. `Content\Strips\Emphasis::parts()` gives the parts of a text in PHP, `Emphasis::plain()` the text without the asterisks (for a `<title>` or an `aria-label`). Style the `<em>` through the class of its element (`.hero__kop em`; in Vue with scoped css `.hero__kop :deep(em)`): the edit shell makes a new `<em>` like one the site printed, with its attributes, or a plain one when the text had none yet.

### Images

An `Image` field stores the id of a file of the [media library](#media) and renders as `{url, alt, width, height, focal, variants, srcset}`, so the site never deals with ids. `RenderStrips` finds the files of every image on the page in one query. Without an image, and when its file is gone from the library or is no image, the field is `null`: show a fallback of your own. The focal point (`x` and `y` from 0 to 1) is the place a crop keeps in view; use it as `object-position`.

`url` is the largest size of the photo (at most `media.image.max_width`). A photo also has narrower sizes (see [Narrower sizes](#narrower-sizes)): `variants` lists them from narrow to wide as `{url, width, height}`, and `srcset` is all of them for the `srcset` of an `<img>`, ending with `url` at its own width (`…/480w.webp 480w, …/960w.webp 960w, …/1440w.webp 1440w, …/teamfoto.webp 1920w`). `srcset` is `null` when there is nothing to choose from: a photo narrower than every size, an svg, an animated gif, or a photo uploaded before the sizes until `made-cms:media-variants` ran. The site says how wide the image is shown with `sizes`, the browser picks the file: a phone that shows the photo at 350 px loads the size of 960 px instead of 1920.

```blade
@if ($strip->foto)
    <img src="{{ $strip->foto['url'] }}" alt="{{ $strip->foto['alt'] }}" width="{{ $strip->foto['width'] }}" height="{{ $strip->foto['height'] }}"
         @if ($strip->foto['srcset']) srcset="{{ $strip->foto['srcset'] }}" sizes="(max-width: 720px) 100vw, 720px" @endif
         style="object-fit: cover; object-position: {{ $strip->foto['focal']['x'] * 100 }}% {{ $strip->foto['focal']['y'] * 100 }}%" data-cms-field="foto">
@endif
```

```tsx
{strip.foto && (
  <img src={strip.foto.url} alt={strip.foto.alt} width={strip.foto.width ?? undefined} height={strip.foto.height ?? undefined}
       srcSet={strip.foto.srcset ?? undefined} sizes={strip.foto.srcset ? '(max-width: 720px) 100vw, 720px' : undefined}
       style={{ objectFit: 'cover', objectPosition: `${strip.foto.focal.x * 100}% ${strip.foto.focal.y * 100}%` }} data-cms-field="foto" />
)}
```

```vue
<img v-if="strip.foto" :src="strip.foto.url" :alt="strip.foto.alt" :width="strip.foto.width" :height="strip.foto.height"
     :srcset="strip.foto.srcset ?? undefined" :sizes="strip.foto.srcset ? '(max-width: 720px) 100vw, 720px' : undefined"
     :style="{ objectFit: 'cover', objectPosition: `${strip.foto.focal.x * 100}% ${strip.foto.focal.y * 100}%` }" data-cms-field="foto" />
```

The alt text belongs to the file, so it is the same on every page; an empty one means the image has none yet, or that it is decorative (left without one on purpose in [Alt-teksten](#alt-teksten)), which a screen reader passes by. An svg has no `width` and `height` (`null`). With `data-cms-field` on the `<img>` the editor sees another image at once, its `srcset` too (the shell leaves `sizes` as the site printed it); a `<picture>` or a background reloads the frame instead. Use `variants` for markup of your own, such as the `<source>` of a `<picture>` or the loader of an image component.

### Files

A `File` field stores the id of a document or a video of the [media library](#media) and renders as `{url, name, extension, kind, mime, size, description}`. The url is the lasting link of the file (`/made-cms/file/{ulid}/{name}`, absolute from `app.url`): it redirects to the address the file has now, so a link a visitor saved or shared keeps working after the editor replaces or renames the file. Without a file, and when its file is gone or of a kind the field does not take, the field is `null`.

The description is the alt text of the file, the same on every page, which the upload field asks for a document ("Omschrijving"). Give the strip a `Text` field for a link text of its own and fall back on the description, then on the name:

```php
Items::make('bestanden', [
    File::make('bestand')->kinds(MediaKind::Document),
    Text::make('titel')->label('Linktekst'),
])->itemLabel('Document'),
```

```blade
<ul data-cms-items="bestanden">
    @foreach ($strip->bestanden as $item)
        <li>
            @if ($item['bestand'])
                <a href="{{ $item['bestand']['url'] }}" data-cms-field="bestand">{{ $item['titel'] ?: ($item['bestand']['description'] ?? $item['bestand']['name']) }}</a>
                <small>{{ strtoupper($item['bestand']['extension']) }} · {{ Number::fileSize($item['bestand']['size'], maxPrecision: 1) }}</small>
            @endif
        </li>
    @endforeach
</ul>
```

```tsx
{strip.bestanden.map((item) => (
  <li key={item.id}>
    {item.bestand && <a href={item.bestand.url} data-cms-field="bestand">{item.titel || item.bestand.description || item.bestand.name}</a>}
  </li>
))}
```

In the side panel the field is a media element of its own: "Kiezen uit media" opens the picker with only the kinds of the field, "Uploaden" takes one file of those kinds and asks its description. A file field reloads the frame after its strip is saved; nothing in it is patched.

### Numbers and amounts

A `Number` renders as an int and a `Money` as `{cents, currency}`, both `null` without a value, so a view never reads a number from a text. Write an amount as the site likes; in cents it has no rounding errors:

```blade
@if ($strip->prijs)
    <p>€ {{ number_format($strip->prijs['cents'] / 100, 2, ',', '.') }}</p>
@endif
```

```tsx
const euros = new Intl.NumberFormat('nl-NL', { style: 'currency', currency: 'EUR' });

{strip.prijs && <p>{euros.format(strip.prijs.cents / 100)}</p>}
```

With `ext-intl` Laravel writes it as well: `Number::currency($strip->prijs['cents'] / 100, in: $strip->prijs['currency'], locale: 'nl')`. The field and Laravel's helper share a name: a PHP file that uses both gives one of them an alias (`use Illuminate\Support\Number as Format;`).

A site that kept a price or a count in a `Text` field changes it to a `Number` or a `Money` without a migration. A stored text that is exactly a number or an amount (`"1850"`, `"1850,50"`) is read as one by the side panel and when the strip renders, and gets its new form when an editor saves the strip. Any other text (`"€ 1.850"`, `"60+"`) is empty: check the stored texts before you switch, because a required field then asks for a value before the page can be published, and an optional one shows nothing.

### Sub-headings in rich text

A `RichText` with `->headings()` takes sub-headings at the levels you give, so an editor can divide a long text. Give the levels below the heading of the strip; an h1 never, the page has its own:

```php
RichText::make('tekst')->headings(['h3', 'h4']),
```

In the side panel the first level is "Tussenkop" and every next one "Kleine tussenkop". Every editor who edits pages makes them; the level of a sub-heading is part of the text, not a choice of the SEO specialist. A sub-heading reaches the site without attributes, holding words with bold, emphasis and links:

```html
<p>Kom gerust een keer meedoen.</p>
<h3>Tijden</h3>
<p>Elke dinsdag om <strong>19:00</strong>.</p>
```

A heading at another level, pasted from Word or Google Docs or stored before, becomes the first level the field takes at or below its own, or else its lowest: with `['h3', 'h4']` an h1 or an h2 becomes an h3 and an h5 an h4. A heading inside a list item, a link, bold or emphasis keeps only its words. Without `->headings()` every heading becomes a paragraph with its words; turning it off again does that to the sub-headings that are stored when they are rendered. Style the sub-headings through the class of the strip (`.tekst h3`), as the headings of the strip itself. Koppen lists them with the strip they stand in.

### Tables in rich text

A `RichText` with `->tables()` takes tables: an editor makes one with "Tabel" in the side panel or pastes one from a spreadsheet, a word processor or another site. Every table reaches the site in one shape, without attributes:

```html
<table>
    <thead><tr><th>Groep</th><th>Dag</th></tr></thead>
    <tbody>
        <tr><td>Jeugd</td><td>Dinsdag</td></tr>
        <tr><td>Senioren</td><td><strong>Donderdag</strong></td></tr>
    </tbody>
</table>
```

The `thead` holds one row of header cells and is there when the editor turned "Kopregel" on; the other rows are in the `tbody`. A cell holds words with bold, emphasis and links, never a paragraph, a list or another table. A pasted table loses its merged cells, alignment and colours, and its caption becomes a paragraph above it. A table is no running text: the summary of a strip, the proposed description of a page and the text around an image leave it out.

Style it through the class of the strip. On a phone a wide table has to fit the screen; this example gives every column the same width and breaks a long word off (with a hyphen in the language of `<html lang>`):

```css
.tekst table { width: 100%; table-layout: fixed; border-collapse: collapse; overflow-wrap: anywhere; hyphens: auto; }
.tekst th, .tekst td { padding: .4em .6em; border-bottom: 1px solid #dedbcd; text-align: left; vertical-align: top; }
```

Without `->tables()` a table keeps its words and loses its tags, as any other markup; turning it off again leaves the words of the tables that are stored.

### Links

A `Link` field and the link of a `Button` go to a destination: a page of the site, a strip on a page, an address (`https://`, a path on the site or `#anchor`), an email with its subject, a phone number or a document of the [media library](#media). Every destination is stored once, in `cms_links`, with its default for how it opens: an address on another site and a document in a new tab, everything else in the same tab, without nofollow, sponsored or ugc. A place may differ from that default; the field then holds `new_tab` or `rel` next to the destination (`{"link": 7, "new_tab": false}`). An email with another subject is another destination.

A field takes a destination as `{"page": 12}`, `{"page": 12, "strip": "<id of the strip>"}`, `{"url": "…"}` (an address with `mailto:` or `tel:` is an email or a phone number), `{"email": "…", "subject": "…"}`, `{"tel": "…"}` or `{"file": 5}` (the id of a document), each with `new_tab` and `rel` (a list of `nofollow`, `sponsored` and `ugc`). A seeder or an import writes them that way; every change of a page makes them a destination (`{"link": 7}`), and so does `php artisan made-cms:links` for every page at once. A path that is exactly the address of a page becomes a link to that page, so it follows the page when it moves; so does a full address of the site itself (`https://example.org/over-ons`, on the host of `app.url`, with or without `www.`). The [lasting link](#media) of a document becomes a link to that document in the same way, so the document stays in the library while the link is there; the lasting link of a photo or a video stays an address, and so does a redirect to one. An address with the anchor of a strip becomes a link to that strip (see [Links to a strip](#links-to-a-strip)). One with a query, or with an anchor no strip of the page has, stays as typed. Until a page changed or the command ran, a link it holds renders as its destination would.

A document is a destination of its own, not a copy of its address: after "Vervangen" in the media library the link opens the new version. It is in use on the page while a link points at it, so the library names that place ("Hero › Knop") and does not delete it; a document that is gone anyway (a version of a page put back after it was deleted) makes the link broken, and it renders as `null`. Use a `Link` for a document a visitor opens from a button or a text, and a [`File` field](#files) for a strip that is about its documents, such as a list of downloads, which shows their kind, size and description.

A link renders as `{href, target, rel}`, or `null` for a page that is a draft or gone. Print it with the component, which adds `target` and `rel` only when the link has them:

```blade
<x-made-cms::link :link="$kaart['link']" field="link" class="kaart__meer">Lees meer</x-made-cms::link>
{{-- <a href="https://www.example.com" target="_blank" rel="noopener" data-cms-field="link" class="kaart__meer">Lees meer</a> --}}
```

#### Links to a strip

A link can go to a strip on a page: below a page or an article, the picker of a link offers "Naar een plek op …", the top of the page or one of its strips. The link follows the strip, also when it moves or gets another name, and renders as the address of the page with the [anchor](#rendering-strips) of the strip (`/lid-worden#contributie`), also on the page of the link itself. While the strip is only in the draft of its page, the link waits like a link to a draft page; a strip that is hidden or gone makes the link broken, so it renders as `null` and the attention points of the page name it. When an editor removes a page and sends its visitors to another one, the links to its strips go along, to the top of that page.

A seeder or an import gives the strip by its id, `{"page": 12, "strip": "9b1c…"}`, or writes the address with its anchor, `{"url": "/lid-worden#contributie"}`, the full address of the site, or `{"url": "#contributie"}` for a strip on the page of the link itself. That address becomes a link to the strip when the page at that address has a strip with that anchor (the key of its strip type, `-2` for the second one: `/#over-ons` is the strip `over-ons` on the home page). Otherwise it stays as typed.

#### Links in rich text

A link in a `RichText` is a destination too. A seeder or an import writes an ordinary link, which becomes a destination when the page is saved, or names the page or the document itself:

```html
<p>Lees eerst <a data-cms-page="12">wie we zijn</a> of bekijk <a href="https://www.example.com">de spelregels</a> en <a data-cms-file="5">het reglement</a>.</p>
```

`<a data-cms-page="12" data-cms-strip-id="9b1c…">` goes to a strip on that page. `data-cms-new-tab="false"` (or `"true"`) and `data-cms-rel="nofollow ugc"` make one link differ from the default of its destination. The package stores the link as `<a data-cms-link="7">`, so print the text only from a rendered strip. A visitor gets the current address, and only the words of a link to a page that is a draft or gone, or to a document that left the library:

```html
<p>Lees eerst <a href="/over-ons">wie we zijn</a> of bekijk <a href="https://www.example.com" target="_blank" rel="noopener">de spelregels</a> en <a href="https://example.org/made-cms/file/01jx2k7c9q8w3m5n6p4r2t1v0y/reglement" target="_blank" rel="noopener">het reglement</a>.</p>
```

An address that can be no destination, such as `lid-worden` without a slash, stays as typed and never stops a save.

#### Where a destination is used

`cms_link_usages` holds every place a destination is linked to: the page, the version (draft or published), the strip, the path of the field and the text the link has there (the text of a button or the words of a link in rich text, else the summary of its item or strip, else the label of the field). In rich text the path ends in the destination and which link to it in the text it is (`tekst.7.1`). The package keeps it in step with every change of a page; `php artisan made-cms:links` builds it again from the strips of every page, deleted pages too. Run it once after the update that brought destinations, once after the update that made the links in rich text destinations, once after the update that made documents and strips destinations, and after content was written without the CMS. It also gives every strip its anchor for good.

### Checking links

Every night `php artisan made-cms:links:check` asks every address the site uses whether it still works: an address a place on a page links to (in the published version or the draft, not of a page in the bin) or a redirect sends its visitors to. It asks a few at a time (`links.check.concurrency`, 5), waits at most `links.check.timeout` seconds (10) for each, asks the headers first and the address itself when a server does not answer those alone, follows up to 10 redirects and reads no more than the status. The same address is asked once, however many places have it. Its requests say who asks: `Mozilla/5.0 (compatible; MadeCmsLinkBot/1.0; +https://your-site/)`; the counts of the CMS leave them out.

- **Works:** the address answers with the page.
- **Broken:** a visitor does not get the page: 404, 410, a domain that does not exist, a server error, no answer in time, a refused connection, an invalid certificate or a redirect without end. An address on another site is broken after the second check in a row, so a night with an outage elsewhere breaks nothing. An address on the site itself (a path, or the address of the site) is asked at `app.url` like any other, as a visitor would get it: a 404, a 410 or a redirect without end break it at once, a server error after the second night; when the site does not answer itself at all, it cannot be checked.
- **Cannot check:** the site refuses the check (401, 403, 429 or another 4xx), but a visitor may get in. The check never asks an address on the server itself or a private network (`localhost`, `127.0.0.1`, `10.x`, `192.168.x`, `169.254.x`), however it is written (`127.1`, `2130706433`) and also not when a name points there or a redirect leads there, unless it is the site itself (its host on the port of `app.url`, or on 80 or 443 when the site runs on one of those), so a link an editor types cannot make the server look around its own network: it looks up every host, refuses a private address, connects to exactly the addresses it checked and follows redirects itself.

A page, a document, an email and a phone number need no request: a link to a page is broken once the page is in the bin or gone for good (a draft is not: the site leaves the link out until the page goes live and then shows it by itself), a link to a document once it left the library, an email and a phone number always work. An anchor is not asked. `LinkStanding::of()` is the one rule for all of them; a page that asks for attention says "Eén link is gebroken".

```php
'links' => [
    'check' => [
        'enabled' => filter_var(env('MADE_CMS_LINK_CHECK', true), FILTER_VALIDATE_BOOL), // the nightly check
        'at' => '03:10', // in the timezone of the app
        'timeout' => 10,
        'concurrency' => 5,
    ],
],
```

`enabled` leaves the nightly check out; the command still checks when it is run by hand. `CheckLink::run($link)` checks one destination at once. `StartLinkCheck::run()` starts a round over every address after the answer of the request is sent, and returns `false` while a round runs already; the command shares that lock, which lapses after 15 minutes. On a site with the `null` cache nothing holds a second round back.

### Links screen

The screen Links at `/made-cms/links` (the admin, the SEO specialist and the webmaster) shows every destination at least one page links to, in the published version or the draft, and not only on a page in the bin:

- **Per destination** ("Per bestemming"), the one on most pages first, with how it stands ("gebroken: domein bestaat niet meer") and how it opens (a new tab, nofollow, sponsored, ugc). The filters count destinations: "Gebroken", "Extern", "Intern" and "Alle"; a document, an email and a phone number are only under "Alle". The screen opens at what is broken, else at the external ones.
- **The panel** of a destination lists its places: the page, the text of the link, the strip, that only the draft or only the site still has it, what the place chose for itself, and a text that says nothing ("hier", "lees meer"), with the title of the page it goes to as a better one. Each place leads to its strip in the edit shell, for an editor who opens the screen of that page.
- **The default** ("Opslaan voor alle 3 pagina's") changes how the link opens in every place that does not choose for itself, at once and without publishing: it changes the destination, never a page. A page, a strip and a document have only the new tab, an email and a phone number nothing.
- **Checking again.** "Nu controleren" asks one address at once; "opnieuw controleren" starts a round over all of them that goes on after the answer, one at a time. An address on another site that fails once is named, and is broken after the second failure.
- **Replacing** ("Vervang", open in the panel of a broken destination) sends every place of the destination to a published page of the site or to an address: a path, an address elsewhere, an e-mail address or a phone number as typed, or an article, a strip (`/pad#anker`) or a document of Media pasted as its address. It holds at once, on the site and in the drafts, without publishing. Every place then opens as the new destination does, except a place that chose for itself, and a new address on another site takes the default of the old one. The redirects to the old destination go along, except one that would go round in circles or cannot end at the new one; the notice names those. It refuses the destination that is there already, an anchor alone, a page that is a draft or in the bin, a hidden strip and an address that goes round in circles, and checks a new address at once. Beside a broken link on a page, "Vervang" leads to it.
- **Per page** ("Per pagina"), the pages in the order of the menu with their internal, external and broken links; a page opens for every link on it. The attention point "Eén link is gebroken" and "Bekijk in Links" on the screen of a page land here.

```php
use Made\CmsPackage\Content\Actions\OpenLinksOverview;
use Made\CmsPackage\Content\Actions\ReplaceLink;
use Made\CmsPackage\Content\Actions\UpdateLinkDefaults;
use Made\CmsPackage\Content\Data\LinkOptions;
use Made\CmsPackage\Content\Data\LinkSearch;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Enums\LinkFilter;
use Made\CmsPackage\Content\Enums\LinkRel;
use Made\CmsPackage\Content\Exceptions\LinkReplacementRefused;

OpenLinksOverview::run(new LinkSearch(filter: LinkFilter::Broken));                  // the destinations, the counts and the panel
UpdateLinkDefaults::run($link, new LinkOptions(newTab: true, rel: [LinkRel::Sponsored]));

try {
    $replaced = ReplaceLink::run($link, LinkTarget::page($contact->id));             // ReplacedLink: the id it went to and what moved
} catch (LinkReplacementRefused $refused) {
    $refused->reason;                                                                // LinkReplacementRefusal::Draft, ::Loop, …
}
```

### The data-cms attributes

- `data-cms-strip` with the id of the strip on the root element of every strip is required. With `id` set to its anchor it is the only dynamic value: the [edit shell](#edit-shell) finds the strip by it, and a [link to the strip](#links-to-a-strip) lands on the `id`.
- `data-cms-field="kop"` on the element that shows a field, and `data-cms-items="knoppen"` on the element around a list, are optional and static. With them the editor sees a change on the site while typing, and clicking the field on the site opens it in the side panel. Without them the frame reloads after the draft is saved, at the same scroll position.

The edit shell patches the element with `data-cms-field` in the page as it is, so the element has to hold the field the way the site prints it:

| Field | The element with `data-cms-field` |
|---|---|
| `Text` | Holds only the text: no icon or other element next to it. With emphasis it holds the text and its `<em>` elements, as `<x-made-cms::emphasis>` prints them. |
| `LongText` | Holds only the text. Print line breaks as `<br>` (`nl2br`) or keep them in the text (`white-space: pre-line`); the shell follows the form it finds. |
| `RichText` | Prints the HTML unescaped: `{!! !!}`, `dangerouslySetInnerHTML`, `v-html`. |
| `Link` | Has the address in its `href`, as `<x-made-cms::link>` prints it. |
| `Button` | Holds only the text and has the address of its link in its `href`. |
| `Heading` | Is the element of its level and holds only the text (with emphasis: and its `<em>` elements), as `<x-made-cms::heading>` prints it. An element of another level reloads the frame. |
| `Image` | Is the `<img>` that shows it, not in a `<picture>`; the shell sets its `src` and `alt`, its `srcset` when the site prints one (the `srcset` of the new file, or its address alone when it has no narrower sizes; `sizes` stays the site's), and its `width` and `height` when the site prints them. Another element (a background) reloads the frame. |
| `File` | Not patched: the frame reloads, since the view prints its name, size or description. |
| `Number` | Holds only its digits, as the field renders them (`{{ $strip->leden }}`). A view that writes the number another way (`1.500`) leaves `data-cms-field` off, so the frame reloads. |
| `Money` | Not patched: the frame reloads, since the view writes the amount itself. |
| `Choice`, `Items` | Not patched: the frame reloads. |

- In `data-cms-items="knoppen"` every direct child is one item, in the order of the list. A `data-cms-field` inside it names a field of that item (`titel`, not `kaarten.0.titel`) and may sit on the child itself. A view that leaves an item out shows fewer children than there are items; the shell then patches nothing in that list and reloads instead.
- An emptied field, a link to a page that is not published, an item that is added, removed or moved, and a strip that is shown or hidden reload the frame: they decide whether an element shows at all, or a default fills them in.
- The shell changes only the text node, `href`, HTML or the attributes of an image inside the element, never the element itself, so React and Vue keep the patch until the page renders again.

```blade
<ul data-cms-items="kaarten">
    @foreach ($strip->kaarten as $kaart)
        <li>
            <h3 data-cms-field="titel">{{ $kaart['titel'] }}</h3>
            <p data-cms-field="tekst">{!! nl2br(e($kaart['tekst'])) !!}</p>
            <x-made-cms::link :link="$kaart['link']" field="link">Lees meer</x-made-cms::link>
        </li>
    @endforeach
</ul>
```

```tsx
<ul data-cms-items="kaarten">
  {strip.kaarten.map((kaart) => (
    <li key={kaart.id}>
      <h3 data-cms-field="titel">{kaart.titel}</h3>
      <p data-cms-field="tekst" className="whitespace-pre-line">{kaart.tekst}</p>
      {kaart.link && <a href={kaart.link.href} target={kaart.link.target ?? undefined} rel={kaart.link.rel ?? undefined} data-cms-field="link">Lees meer</a>}
    </li>
  ))}
</ul>
```

```vue
<ul data-cms-items="kaarten">
  <li v-for="kaart in strip.kaarten" :key="kaart.id">
    <h3 data-cms-field="titel">{{ kaart.titel }}</h3>
    <p data-cms-field="tekst" style="white-space: pre-line">{{ kaart.tekst }}</p>
    <a v-if="kaart.link" :href="kaart.link.href" :target="kaart.link.target" :rel="kaart.link.rel" data-cms-field="link">Lees meer</a>
  </li>
</ul>
```

## Media

The media library holds every photo, document and video of the site in one place. A strip stores the id of a file, so a file changes everywhere it is used, and its alt text belongs to the file: written once, it holds on every page.

Files go to the disk in `media.disk` (env `MADE_CMS_MEDIA_DISK`, default `public`). A visitor must be able to open them by url, so use the `public` disk after `php artisan storage:link`, a local disk with a `url`, or an S3 disk such as DigitalOcean Spaces (see [DigitalOcean Spaces and other S3 disks](#digitalocean-spaces-and-other-s3-disks)). A local disk without a `url` is refused with a `MediaDiskNotUsable` exception the first time the library is used; the site and artisan keep working until then.

The library writes every file with a visibility of its own, whatever the `visibility` of the disk: the photo, its narrower sizes, its thumbnail and a file kept as it came in are public, the original of a photo is private, and so is a former version that waits to be put back after a replacement. On a local disk that is 0644 for a public file and 0600 for the original, in folders of 0755. PHP still reads the original to crop the photo again; a web server that runs as another user than PHP cannot serve it. Where the web server runs as the same user (Herd, `php artisan serve`, many servers with one user), it could, and the name of 40 random characters keeps the original from being found.

An upload is checked before anything is stored. The type is read from the contents, never from the name; a file larger than `media.max_upload_kb` (default 25 MB) or of a type outside `media.allowed_mimes` (jpg, png, webp, gif, svg, pdf and mp4) is refused with a message for the editor. Each file gets a folder of its own, `media/{ulid}/`:

- A photo (jpg, png, webp or a gif that does not move) is turned upright by its EXIF orientation, scaled down to at most `media.image.max_width` (1920 px, never up) and stored as `media.image.format` (webp) at `media.image.quality` (82), without the metadata of the camera. The upload is kept next to it under a name nobody can guess from the url of the photo, because it still holds the full size and that metadata; a later crop starts from it. A thumbnail for the tiles of the CMS goes next to them (see [Thumbnails](#thumbnails)), and so do its narrower sizes for a `srcset` (see [Narrower sizes](#narrower-sizes)).
- An svg is stored as the check read it, in UTF-8, and only when it does nothing but draw. One with a script, an event attribute, html, an entity, a reference outside the drawing or a style that loads something is refused, because whoever opens its url would run it on the domain of your site. So is one that is not in UTF-8 or whose declaration names another encoding, such as UTF-7: a browser reads it as UTF-8 and could find a script the check did not see. A new version of a file goes through the same check.
- An animated gif, a pdf and an mp4 are stored exactly as they came in.

An svg uploaded before the check read every svg as UTF-8 may hide a script. Check the svgs of the library again once with:

```bash
php artisan made-cms:media-svgs
```

It names every svg the check refuses now, with its number and the reason, and fails when it names one; it changes nothing, so no page loses an image. Replace or delete the svgs it names in Media. An svg it does not name is safe as it is. `CheckStoredSvgs::run()` does the same in code.

Serve the svgs of the media disk with `Content-Security-Policy: script-src 'none'` (or `sandbox`) as well, so a browser runs no script from them whatever they hold. The package cannot add that header: the lasting link of a file sends the browser on to the disk, which serves it. For the `public` disk that is a rule of the web server for `/storage/*.svg`; for a Space, a header on the bucket or the CDN.

Photos are scaled in the request with [Intervention Image](https://image.intervention.io) and `media.image.driver` (env `MADE_CMS_IMAGE_DRIVER`: `gd`, the default, or `imagick`).

The Actions, for your own imports or seeders:

```php
use Made\CmsPackage\Content\Actions\UpdateAltText;
use Made\CmsPackage\Content\Actions\UploadMedia;
use Made\CmsPackage\Content\Data\UploadedMedia;

$media = UploadMedia::run(new UploadedMedia(
    path: storage_path('import/teamfoto.jpg'),   // a readable file on the server
    filename: 'Teamfoto Zomer.jpg',          // becomes the name teamfoto-zomer
    folderId: null,
    uploadedBy: null,                            // the id of the editor, when there is one
));

UpdateAltText::run($media, 'Het eerste team na de kampioenswedstrijd');
```

A photo can be cropped again from its original with `CropImage`, renamed with `RenameMedia` and moved with `MoveMedia` (see [Cropping](#cropping)). A file gets a new version, is put back and leaves the library with these Actions (see [Versions, downloading and deleting](#versions-downloading-and-deleting)):

```php
use Made\CmsPackage\Content\Actions\DeleteMedia;
use Made\CmsPackage\Content\Actions\ReplaceMedia;
use Made\CmsPackage\Content\Actions\RestoreMediaVersion;

// A new version under the same id: of the same kind, in a folder of its own, with the name of the upload.
$media = ReplaceMedia::run($media, new UploadedMedia(storage_path('import/teamfoto-2026.jpg'), 'Teamfoto 2026.jpg', null, $editorId));

// The former version waits; putting it back swaps the two, so doing it again undoes it.
$media = RestoreMediaVersion::run($media);

// Deletes what no page uses, every version with it, and keeps the rest.
$result = DeleteMedia::run([$media->id, $other->id]);
$result->deleted; // list<Media>
$result->kept;    // list<Media> a page uses
```

A refused file throws a `ValidationException` keyed by `file` (an alt text longer than 255 characters one keyed by `alt`). `UploadMedia` dispatches `MediaUploaded` and `UpdateAltText` dispatches `AltTextUpdated`, both after the commit. Read the library with `Media::query()->images()`, `->ofKind(MediaKind::Document)`, `->inFolder($folder)`, `->withoutAlt()`, `->search('zomer')`, `->newestFirst()`, `->byName()` and `->countPerFolder()`, and the folders with `MediaFolder::query()->alphabetical()`. `ListMedia::run(new MediaFilter(...))` gives one page of the library (40 files, with the url a visitor opens each at) and `ListMediaFolders::run($kind)` the folders with the number of their files. A strip holds an image of the library through the field type `Image` (see [Images](#images)); `FindMedia::run($ids)` gives files with the url a visitor opens them at.

### DigitalOcean Spaces and other S3 disks

The library can keep its files on a DigitalOcean Space, so the storage grows apart from the app server, which only has to follow the traffic. It is an option: the `public` disk keeps working as it does. Install the S3 adapter of Flysystem:

```bash
composer require league/flysystem-aws-s3-v3 "^3.0"
```

Add a disk to `config/filesystems.php`, with `url` on the CDN address of the Space, and point the library at it:

```php
'spaces' => [
    'driver' => 's3',
    'key' => env('SPACES_KEY'),
    'secret' => env('SPACES_SECRET'),
    'region' => env('SPACES_REGION', 'ams3'),
    'bucket' => env('SPACES_BUCKET'),
    'endpoint' => env('SPACES_ENDPOINT', 'https://ams3.digitaloceanspaces.com'),
    'url' => env('SPACES_URL'), // the CDN address: https://{bucket}.ams3.cdn.digitaloceanspaces.com
    'throw' => false,
],
```

```dotenv
MADE_CMS_MEDIA_DISK=spaces
```

Keep File Listing of the Space off, so nobody lists the files of the library.

The library gives every file its ACL itself: `public-read` for the photo, its thumbnail and a file kept as it came in, `private` for the original of a photo, which then answers 403, through the CDN too. The visibility of the disk does not matter. Spaces supports these ACLs; an AWS bucket with ACLs disabled (Object Ownership "Bucket owner enforced") refuses every write that carries one, so it is not supported. Every file a visitor opens (the photo, its thumbnail, an svg, a gif, a pdf and an mp4) is written with `Cache-Control: public, max-age=31536000, immutable`: every crop, every new name and every new version writes at a new address, so a browser and the CDN may keep it for a year. The original gets no cache header. A replaced file is gone for a visitor at once, because its former version is made private, but a CDN may still serve a copy it holds until that expires: purge the CDN when a file must be gone everywhere at once. A wrong endpoint, bucket or key shows at the first upload, as a `MediaNotStored` exception (or the exception of Flysystem with `'throw' => true`).

What stays on the app server:

- Uploads go through the app server to the Space, never from the browser straight to the Space: the library reads the contents of every file before it stores it.
- Scaling down, cropping and making thumbnails run on the app server, in the request. Cropping a photo of 12 MP takes about 140 MB, so the `memory_limit` of 256 MB stays.
- For the crop step and for the crop itself the app server fetches the original from the Space.

With a Content Security Policy, allow the domain of the disk (the CDN address of the Space) in `img-src`, and in `media-src` when the site shows videos: the site and the screens of the CMS show the photos and thumbnails from there. The crop step needs no CORS on the Space, because it fetches the original through the app.

### Uploading in the CMS

Editors upload through one upload field, the same in the media library, the picker and the edit shell. The media library, the media element of the side panel and the picker show it, and every file it takes asks its alt text once the batch is in (for a document the description of its download link). Its endpoints:

| Request | Does | Answers |
|---|---|---|
| `POST /made-cms/media` | Takes one file (`file`, multipart) into the library, in the folder `folder` when given, through `UploadMedia`. | 201 with `{"file": …}`; 422 keyed by `file` (the message of the check) or `folder`. |
| `PUT /made-cms/media/{media}/alt` | Gives a file its alt text (`{"alt": "…"}`, blank takes it away) through `UpdateAltText`. | 200 with `{"file": …}`; 422 keyed by `alt`; 404. |
| `GET /made-cms/media/{media}/crop` | A photo as the crop step shows it, through `DescribeMediaCrop`. | 200 with `{"file", "folder", "original": {"url", "width", "height", "size", "extension"}, "crop", "scale_down", "pages", "line", "used"}`; 404 for a file without an original. |
| `GET /made-cms/media/{media}/original` | The whole original of a photo, upright, scaled down and without metadata, through `MakeOriginalPreview`; never stored by a cache. | 200 with the image; 422 keyed by `crop` when the original cannot be read; 404. |
| `PUT /made-cms/media/{media}/name` | Gives a file another name (`{"name": "…"}`, made a slug) through `RenameMedia`; its address changes with it. | 200 with `{"file": …}`; 422 keyed by `name`; 404. |
| `PUT /made-cms/media/{media}/move` | Puts a file into a folder (`{"folder": id}`, `null` for none) through `MoveMedia`. Only for an editor who opens the media library. | 200 with `{"file": …}`; 422 keyed by `folder`; 403; 404. |
| `POST /made-cms/media/{media}/crop` | Cuts a photo from its original (`{"crop": {"x", "y", "width", "height", "rotation", "flip"}, "focal": {"x", "y"}, "scale_down": true}`) through `CropImage`. | 200 with `{"file": …}`; 422 keyed by `crop`, `crop.*`, `focal.*` or `scale_down`; 404. |

`file` is the file as the CMS shows it: `{id, url, thumb, name, extension, meta, folder, folder_id, alt, image, kind, file, size}`, with `thumb` as the url to show it small at (see [Thumbnails](#thumbnails)), `extension` as the type of the file a visitor gets ("webp" for a photo that was scaled down), `meta` as "1920 × 1280 · 388 kB" and `image` as the site renders it; never its place on the disk. Both endpoints open for an editor who opens the pages or the media library, so every role uploads a photo while editing a page. A guest gets 401.

The field sends files one at a time, refuses a file larger than `media.max_upload_kb` before it travels (the server checks every file again) and keeps an error with its file while the others go on. PHP must let the upload through: with an `upload_max_filesize` or `post_max_size` below `media.max_upload_kb` the field tells the editor that the server is the limit.

A screen of the CMS includes the field with the partial `made-cms-package-launcher::cms.partials.upload` and `['upload' => UploadField::make($folder)]`, and loads `$upload['script']`. `UploadField::image($folder)` gives the field of an image: one photo at a time, only the image types of `media.allowed_mimes`, in the singular. `UploadField::images($folder)` gives the field of a list of images: several photos at once, also only the image types. `UploadField::file($folder, ...$kinds)` gives the field of a [file field](#files): one document or video at a time, only those kinds (of `media.allowed_mimes`; `null` when the library takes none of them), asking its description. A field of some kinds says them in `config.kinds` and refuses another kind before it travels. The script also starts a field a screen puts on the page later. A screen hears what happens through events that bubble from the field: `made-cms:upload` `{busy, done, total, failed, percent, sending}`, `made-cms:uploaded` `{file}` and `made-cms:upload-closed` `{files}`; it opens the file chooser from a button of its own with `made-cms:upload-choose` (dispatched in the click of the editor) and hands the field the files of a drop zone of its own with `made-cms:upload-take` `{transfer}` (or `{files}`); it stops what is still on its way with `made-cms:upload-stop` on the field (a file the server is storing already lands in the library), and sends it into another folder with `made-cms:upload-folder` `{folder: {id, name}}` (`{folder: null}` for "Alle bestanden"): the files that come in from then on go there, a file in the field already keeps its folder. A screen that leaves the field (a dialog that closes) finishes it first with `made-cms:upload-finish` `{wait}`: a typed alt text is stored, without one it is "later", and `wait` gets a promise of `false` when the server refused an alt text, which then stays with its file.

### Choosing from the library

"Kiezen uit media" in the media element of an image opens the picker: the images of the library in a dialog above the edit shell, with the folders and the number of their images on the left, the upload field of one photo below them, a search in the name and the alt text, "Nieuwste eerst" (off sorts by name), "Zonder alt-tekst" and the images as tiles, 40 at a time. "Deze gebruiken" makes the chosen photo the value of the field, saved to the draft; a photo uploaded in the picker is the choice at once, and an alt text typed for it is stored when it is used or the picker closes. Documents and videos are not shown. From the media element of a [file field](#files) the picker opens in the stand of that field: only its kinds ("Kies een document", "Documenten"), with the upload field of one file of those kinds and without "Zonder alt-tekst" and "Meerdere kiezen" (`made-cms:pick` with `kinds`). Opened from an image in an item of a list (a gallery), the picker chooses several photos at once: "Meerdere kiezen", Cmd/Ctrl-click or Shift-click (a range) select them, each with its number, also from other folders; "Deze 3 gebruiken" puts the first in that item and makes every next one a new item right after it, as many as the `max` of the list leaves, and photos uploaded there several at a time join the selection. The side panel then says what it added, with "Ongedaan maken". The folder the editor opens is remembered for the session: the next picker opens there and the side panel uploads into it, also in the next edit shell.

The picker reads the library over JSON, through endpoints the media library uses too:

| Request | Does | Answers |
|---|---|---|
| `GET /made-cms/media/files` | One page of the library through `ListMedia`: `folder`, `q` (name, alt text or the title of a page the file is on), `kind` (`image`, `document`, `video`) or several kinds as `kinds[]` (the picker of a file field, and `kinds[]=document` the documents of the picker of a link), `without_alt` (`1`), `sort` (`newest`, the default, or `name`) and `page`. | 200 with `{"files": […], "page", "total", "more", "summary"}`, every file as `file` of the upload answer and `summary` as "12 afbeeldingen"; 422 keyed by `folder` (gone) or the filter. |
| `GET /made-cms/media/folders` | The folders from a to z through `ListMediaFolders`, counting one kind with `kind` or several with `kinds[]`, the images without an alt text with `without_alt` and the files a search finds with `q`. | 200 with `{"all", "folders": [{"id", "name", "count"}], "counts": {"all", "image", "document", "video", "without_alt"}}`, `counts` for the whole library. |
| `PUT /made-cms/media/chosen-folder` | Remembers the folder an editor opened for the session (`{"folder": id}`, `null` for "Alle bestanden"). | 204; 422 keyed by `folder`. |

They open for an editor who opens the pages or the media library, like uploading; `made-cms/media` itself is the address of the screen Media (see [The media library](#the-media-library)). A screen shows the list with the partial `made-cms-package-launcher::cms.partials.media-browser` and `['browser' => MediaBrowser::make($folder, $kind, $upload), 'empty' => '…']` and loads `$browser['script']`; it hears `made-cms:media-chosen` `{file}` and `made-cms:media-folder` `{folder}` from the list. The session is written back as a whole after every request, so a request that overlaps the one that remembers a folder can bring back the former folder; the open shell keeps the folder in its script.

### The media library

The screen Media (`/made-cms/media`, for an editor who opens `Screen::Media`) holds every photo, document and video of the site. Across the top are the search (name, alt text or the title of a page the file is on), one group of filters with the numbers of the whole library (every kind, a kind, or the images without an alt text) and the folders as chips. Below them are the files, as tiles or as the same tiles in rows of a list, newest first or by name, with a trail of the open folder, and a side column for the chosen file: its alt text with "Opslaan", the pages it is used on with a link to their edit shell (an article named after its collection, "Nieuws › De open dag"), its actions ("Bijsnijden" for a photo, "Vervangen", "Downloaden" and "Link kopiëren"), its folder, the line of its versions with "Terugzetten", and "Verwijderen". "Uploaden" and files dropped on the files go into the open folder, through the upload field and the crop step.

The library also manages its folders, one level deep: "Nieuwe map" next to "Uploaden", and "Hernoemen" and "Verwijderen" next to the trail of the open folder (only an empty folder is deleted; otherwise the message says how many files it still holds). "Map" with "Verplaatsen" in the side column moves the chosen file into another folder or into "Alle bestanden", without a mouse. "Selecteren" next to the views, or Cmd/Ctrl- and Shift-click on a tile, selects several files to move at once, and a tile dragged onto a folder chip, or onto "Alle bestanden" in the trail, moves it there, with the whole selection when it is selected. One message below the chips says what a folder or a move did. Browsers that drag no buttons (Firefox) move files with the side column.

The address holds what the screen lists, so a reload or a link opens it the same, also on one file:

```php
// "Bekijk in Media" for a file, or the images without an alt text in a folder.
$url = route('made-cms-package.screens.media', ['file' => $media->id]);
$url = route('made-cms-package.screens.media', ['folder' => $folder->id, 'without_alt' => 1]);
```

The query takes `folder`, `kind` (`image`, `document`, `video`) or `without_alt=1`, `q`, `sort=name` and `file`; what it does not know is left out, and a folder that is gone opens "Alle bestanden". The first page of files and the folders come with the page, so the screen shows them without a request. The side column reads a file with its places, and the library manages its folders and moves the files an editor chose, through endpoints that open for the media library only:

| Request | Does | Answers |
|---|---|---|
| `GET /made-cms/media/{media}` | A file with the pages it is used on and its history, through `DescribeMedia`. | 200 with `{"file", "history", "removal", "replace", "heading", "pages": [{"title", "url", "deleted", "note", "places": [{"where", "note"}]}]}`: `file.link` the lasting link of the file, `history` the line "Geüpload door … op … · versie 2 · vervangen door …" with the version that waits (`previous`, the name of its button as `restore`, `can_restore`), `removal` whether it can be deleted with the reason (`allowed`, `note`), `replace.warning` what replacing changes on the pages it is on (`null` for none), `heading` as "Gebruikt op 2 pagina's" (a deleted page does not count), `url` the edit shell of the page (`null` for a deleted page), `note` for a page in the bin or places in one version only; 403; 404. |
| `POST /made-cms/media/{media}/replace` | Takes one `file` as the new version of a file, through `ReplaceMedia`. | 200 with `{"file", "notice"}` ("Vervangen door teamfoto-2026.webp. Op de site staat nu de nieuwe versie."); 422 keyed by `file` for a file the library refuses or of another kind; 404. |
| `POST /made-cms/media/{media}/restore` | Puts the version that waits back, through `RestoreMediaVersion`. | 200 with `{"file", "notice"}` ("Versie 1 is teruggezet. Versie 2 staat nog klaar om terug te zetten."); 422 keyed by `version` when none waits; 404. |
| `GET /made-cms/media/{media}/download` | Saves a file, read through the app: of a photo its original as it was uploaded, of any other file the file itself (`OpenMediaDownload`). | 200 with `Content-Disposition: attachment; filename={name}.{extension}`, never cached; 404 when the file is not on the disk. |
| `POST /made-cms/media/delete` | Deletes the chosen files no page uses (`{"files": [id, …]}`, at most 200) and keeps the rest, through `DeleteMedia`. | 200 with `{"deleted", "kept", "missing", "notice", "refusal"}`: the ids, and what to tell the editor in words ("2 bestanden verwijderd.", "logo.svg staat nog op een pagina en blijft staan."); 422 keyed by `files`. |
| `PUT /made-cms/media/move` | Puts the chosen files into a folder (`{"files": [id, …], "folder": id}`, `null` for none, at most 200), all or none of them, through `MoveMedia`. | 200 with `{"files": […]}` by id, without a file that is gone; 422 keyed by `files` or `folder`. |
| `POST /made-cms/media/folders` | Adds a folder (`{"name": "…"}`, trimmed with single spaces, at most 60 characters, unique whatever its capitals) through `CreateMediaFolder`. | 201 with `{"folder": {"id", "name"}}`; 422 keyed by `name`. |
| `PUT /made-cms/media/folders/{folder}` | Gives a folder another name (`{"name": "…"}`) through `RenameMediaFolder`; its files stay in it. | 200 with `{"folder": …}`; 422 keyed by `name`; 404. |
| `DELETE /made-cms/media/folders/{folder}` | Deletes an empty folder through `DeleteMediaFolder`. | 204; 422 keyed by `folder` for a folder that holds files ("Teams heeft nog 14 bestanden. Zet ze eerst in een andere map."); 404. |

### Versions, downloading and deleting

A file of the library gets a new version under the same id with `ReplaceMedia`, so it changes on every page that shows it at once, the published ones too, without a publication. Only a file of the same kind replaces it (an image by an image, an svg or an animated gif too; a document by a document; a video by a video), because an image field on a page would break on anything else. The new version is checked and stored as an upload is, in a folder of its own (`media/{ulid}/{8 random}/`), takes the name of the upload and has no crop or focal point; the alt text, the folder and who uploaded the file stay. The version the site showed waits to be put back and is private from then on, so a visitor no longer opens it. One version waits at a time: `RestoreMediaVersion` swaps it with the version the site shows, so putting it back again undoes it, and the next replacement takes the oldest off the disk. `cms_media` keeps the number of the version, who placed it (`replaced_by`, `replaced_at`) and the version that waits (`previous`).

`OpenMediaDownload` gives a file to save, read through the app from the disk: of a photo its original as it was uploaded (full size, its own type, not cropped), of any other file the file itself.

Every file has a lasting link on the domain of the site, `/made-cms/file/{ulid}/{name}`: it sends the visitor to the address the file has now, so a link pasted into a newsletter keeps working when the file is replaced, cropped or renamed. It is open to anyone, without a session or a cookie, and gives a 404 once the file left the library. The key is the folder of the file on the disk, which its address shows already. It ends without an extension, so a rule of the web server for `\.pdf$` never takes it for a file on the disk.

In the media library "Vervangen" opens the field of a new version below the actions of the chosen file; a photo goes on to the crop step. "Terugzetten" is next to the line of its versions, "Downloaden" saves it, "Link kopiëren" copies its lasting link (or shows it to copy by hand when the browser refuses), and "Verwijderen" asks inline, for the chosen file or for a selection, and says beforehand what a page still uses (a strip, the share image or the photo of an article, or a link to a document). A host that wants the field of a new version elsewhere includes `cms.partials.upload` with `UploadField::replace()` and points it at a file with `made-cms:upload-target {media: {id, kind, name}}`.

`DeleteMedia` deletes only a file no page uses: a place in the draft or the published version of a page, also in a hidden strip or on a page in the bin until it is pruned, keeps it. It leaves for good, with every version, and its folder leaves the disk once the change is committed. `SyncMediaUsage` reads the files it gives a place with a shared lock, so a strip saved while its file is deleted never gets a place for a file that is gone. `MediaReplaced`, `MediaVersionRestored` and `MediaDeleted` are dispatched after the commit.

### Cropping

A photo that was scaled down keeps its original, so it can be cut again from the original as often as the editor likes. The crop step is a dialog in the CMS: "Bijsnijden" in the media element and in the side column of the media library opens it for a photo, and a photo uploaded in the picker or the media library goes there as soon as its batch is in. It shows the whole original on a stage, with the frame of the crop (drag it, pull a corner, or move it with the arrow keys), the ratios Vrij, 16:9, 4:3, 3:2, 1:1 and Origineel, turning left and right, mirroring, "Herstel" and the focal point. On the right the editor switches "Verkleinen voor het web" (at most `media.image.max_width`; off keeps the size of the crop, still as `media.image.format`), with the size of the original and an estimate of the photo, and gives the file its name, its alt text and, with access to the media library, its folder. "Opslaan" stores it; "Zo laten, zonder snijden" stores only the fields on the right. A photo that is on pages says on how many: a crop changes the file, so it changes on every page at once, the published ones too, without a publication.

In code:

```php
use Made\CmsPackage\Content\Actions\CropImage;
use Made\CmsPackage\Content\Actions\MoveMedia;
use Made\CmsPackage\Content\Actions\RenameMedia;
use Made\CmsPackage\Content\Data\CropArea;
use Made\CmsPackage\Content\Data\CropMedia;

$media = CropImage::run($media, new CropMedia(
    area: new CropArea(x: 240, y: 344, width: 3520, height: 1980, rotation: 90, flip: false),
    focalX: 0.46,       // from 0 (left) to 1 (right) of the photo that comes out
    focalY: 0.44,       // from 0 (top) to 1 (bottom)
    scaleDown: true,
));

RenameMedia::run($media, 'Teamfoto Zomer 4');   // becomes teamfoto-zomer-4
MoveMedia::run([$media->id, $other->id], $folder->id); // null for "Alle bestanden"
```

The area is in pixels of the original as the editor sees it: upright (by its EXIF orientation), turned clockwise by `rotation` (0, 90, 180 or 270), then mirrored left to right when `flip`; `CropArea::onOriginal()` takes it back onto the original. An area outside the photo is refused with a `ValidationException` keyed by `crop`, and a file without an original (an svg, an animated gif, a document, a video) throws `MediaNotCroppable`. The crop is stored in the column `crop` of `cms_media` (null for the whole original, not turned and scaled down), so the next crop starts where the editor left off, and the upright size of the original in `original_width` and `original_height`. When only the focal point changes no file is written.

Every crop writes the photo at a new address in a folder of its own next to the original (`media/{ulid}/{random}/{name}.webp`) with its narrower sizes and a new thumbnail, so no browser or CDN keeps the former photo; the former files leave the disk after the commit. A page that a host or CDN cached keeps pointing at the former address until its cache runs out. Renaming moves the photo to the new name in its folder, so its address changes too. `CropImage`, `RenameMedia` and `MoveMedia` dispatch `MediaCropped`, `MediaRenamed` and `MediaMoved` after the commit.

The site uses the focal point as `object-position` (see [Images](#images)), so a photo cut to fit a phone keeps what matters in view.

A screen of the CMS includes the step with the partial `made-cms-package-launcher::cms.partials.crop` and `['crop' => CropStep::make($moves)]` (`$moves` when the editor opens the media library) and loads `$crop['script']`. It opens the step with `made-cms:crop` `{files, opener, upload, done(results)}` on the dialog, the files as the upload field gets them; `done` gets `[{file, handled}]` when the step closes, and every file of which anything was stored bubbles up as `made-cms:media-changed` `{file}`. The step sets `taken` on the detail when it opens for the files; when it stays unset (the step is open already, or its script did not load) there is no `done` to wait for. An upload field given `crop: true` (`UploadField::make($folder, crop: true)`) hands the photos of a batch to the step on the page itself, while the editor still sees the field; a photo that comes in after its dialog closed, or that the step does not take, asks its alt text in the field.

### Thumbnails

A photo that was scaled down gets a thumbnail when it is uploaded: the photo as the site shows it, scaled down until it just covers 480 × 360 (a tile of the library on a sharp screen; never up, never cropped), as `thumb-{random}.webp` in its folder (`media.image.format` at `media.image.quality`). It is made from the photo the site shows, not from the original. The tiles of the picker, the choice at its foot and the row of a photo in the upload field load it, so a page of 40 tiles loads a few dozen kB per photo instead of the full photo; the media element of the side panel shows the photo itself. A strip never renders the thumbnail, so the site keeps the photo.

The CMS gets it as `thumb` of a file: the url of the thumbnail, of the file itself for an image without one (an svg, an animated gif) and `null` for a document or a video. An svg, an animated gif, a pdf and an mp4 get no thumbnail.

Photos uploaded before the library made thumbnails have none yet; their tiles load the photo itself until they get one. Give them one with:

```bash
php artisan made-cms:media-thumbnails
```

It reads each photo from the media disk, skips a photo that has a thumbnail, and names a photo whose file is not on the disk or cannot be read, while the others go on; the command then fails. `MakeMissingThumbnails::run()` does the same in code and `MakeThumbnail::run($contents)` makes the thumbnail of one photo without storing it.

### Narrower sizes

A photo that was scaled down also gets narrower sizes, so a site offers a phone a smaller file in a `srcset` (see [Images](#images)): one per width of `media.image.variants` (480, 960 and 1440 by default) that is narrower than the photo itself, never as wide or wider, with the proportions of the photo, as `media.image.format` at `media.image.quality`. A photo of 1000 px gets 480 and 960, one of 400 px none. They are made from the photo the site shows, so they show what a crop kept, and lie next to it as `{width}w.webp` (`media/{ulid}/480w.webp`, `media/{ulid}/{random}/480w.webp` after a crop): named after their width, never after the name of the file, so a new name leaves them as they are. They are public with the cache header of the photo. An svg, an animated gif, a document and a video get none; `media.image.variants` set to `[]` makes none.

The sizes follow the photo: a crop and a new version get sizes of their own at their new address and the former ones leave the disk, a version that waits to be put back keeps its sizes private, putting it back opens them again, and deleting a file takes them along. `cms_media.variants` holds them (`[{path, width, height}]`, `null` while they were not made). They cost three files per photo, together about three quarters of the bytes of the photo, and a little time when a photo is uploaded or cropped; the memory a crop needs stays as it was, because they are made from the photo the site shows, one after the other on one image.

Photos uploaded before the library made narrower sizes have none yet, so their `srcset` is `null`. Give them their sizes with:

```bash
php artisan made-cms:media-variants
```

It reads each photo from the media disk, skips a photo that has its sizes, and names a photo whose file is not on the disk or cannot be read, while the others go on; the command then fails. It makes only what is missing: other widths in `media.image.variants` reach the photos uploaded or cropped after the change. `MakeMissingVariants::run()` does the same in code and `MakeImageVariants::run($contents)` makes the sizes of one photo without storing them.

### Where a file is used

The table `cms_media_usages` holds a row for every place a file is used: a field of a strip in the published version of a page, and in its draft while there is one, and a place of the page itself, outside its strips and its draft: its share image and the photo of an article (`UsageVersion::Page`, `PagePlace::ShareImage` and `PagePlace::Photo`, without a strip). A hidden strip counts, an image or a file in an item of a list counts by its own place, and a deleted page keeps its rows while it can be restored. Every change of the strips through the Content Actions (saving, adding, moving, hiding, removing and restoring a strip, publishing, discarding the draft) and of the share image (`SetPageShareImage`) and the photo of an article (`UpdateArticleListing`) brings the rows of the page up to date in the same transaction, so the host never writes them.

```php
use Made\CmsPackage\Content\Actions\ListMediaPlaces;
use Made\CmsPackage\Content\Models\Media;

Media::query()->inUse()->count();               // files on a page, in a draft or on a deleted page
Media::query()->withoutAlt()->inUse()->count(); // images on a page without an alt text

$places = ListMediaPlaces::run($media);         // load a list with Media::query()->withUsage()

$places->pageCount();                           // "Gebruikt op 2 pagina's"
$places->places[0]->pageTitle;                  // "Onze teams"
$places->places[0]->where;                      // "Hero › Achtergrondfoto", "Fotorij › Foto 3 › Afbeelding" in a list, or "Deelafbeelding"
```

`where` comes from the labels of the strip type and its fields (an item of a list by its `itemLabel()` and number); when the type left the catalogue or no longer has the field it is the keys, `hero › foto`. The share image of a page is named "Deelafbeelding" and the photo of an article "Foto bij het bericht"; they come before the places of its strips. A place has the page, the strip, the path of the field (`fotos.2.afbeelding`), the versions it is in (`$place->in(UsageVersion::Published)`, `$place->ofPage()` for the share image and the photo), whether its page is deleted, whether it is an article (`$place->pageIsArticle`) and whether visitors get the file there now (`$place->shownOnSite()`). The library leads from a place in a strip to the edit shell, from the photo of an article to "In de lijst" on its screen and from a share image to its card. A file that is used cannot be deleted: the foreign key of the table refuses it.

Content written without the Actions (a seeder with the page factory, an import) has no rows yet. Build them from the strips, the share image and the photo of every page with:

```bash
php artisan made-cms:media-usage
```

Run it once after updating a site that already had content, and after such a write. A strip whose type left the catalogue cannot be read, so it keeps the rows it had.

Config keys: `media.disk`, `media.max_upload_kb`, `media.allowed_mimes`, `media.image.driver`, `media.image.max_width`, `media.image.variants`, `media.image.format` and `media.image.quality`.

## Launcher

Once the package is installed, a MADE tile appears in the bottom-right corner of every full HTML page served through the `web` middleware group. Clicking it opens the Made CMS login panel over the site. There is nothing to publish or register: the middleware, markup, stylesheet, script and fonts (Nunito and Instrument Sans, both SIL Open Font License) are served straight from the package. They are deliberately not publishable, so they always update together.

The tile is only shown to:

- editors whose device was remembered by a previous CMS login (the encrypted `made_cms_editor` cookie), and
- visitors from the IP addresses in `MADE_CMS_LAUNCHER_IPS`.

A logged-in editor gets the edit bar instead, from any IP address.

```dotenv
MADE_CMS_LAUNCHER_IPS=203.0.113.5,198.51.100.0/24   # comma separated, CIDR and IPv6 allowed
MADE_CMS_LAUNCHER_ENABLED=false                      # switch the tile off, e.g. in phpunit.xml
MADE_CMS_LOCALE=nl                                   # language of the tile and panel, defaults to nl
```

Paths in `launcher.except` (default `nova*`, `telescope*`, `horizon*`, `pulse*`) and the CMS's own routes never get the tile. JSON, redirects, downloads, Inertia visits and error pages are left untouched.

Keep in mind:

- The tile only hides or shows the door. It never grants access; the login itself does.
- Behind a load balancer or proxy, the IP allowlist only works when the application trusts the proxy (`trustProxies`), otherwise every visitor has the proxy's IP address.
- Pages with the tile are sent as `Cache-Control: private, no-store`. A full-page cache in front of the application (a CDN "cache everything" rule, `spatie/laravel-responsecache`) can still store a page with the tile and show it to everyone; exclude those pages or disable the launcher.
- With a Content Security Policy, allow `'self'` for `script-src`, `style-src`, `font-src` and `connect-src`. A Vite CSP nonce is added to the script automatically. When the media library stores its files on another domain, such as a Space, allow that domain in `img-src` (and `media-src` for video) too; see [DigitalOcean Spaces and other S3 disks](#digitalocean-spaces-and-other-s3-disks).

### Light or dark

Every editor chooses a theme in the account menu or on the page Je account: Systeem (the light or dark mode of their computer), Licht or Donker. It works at once and holds for their account on every device. The encrypted `made_cms_theme` cookie keeps it in the browser, so the tile, the panel and the login page look the same before a login; a login and a logout set it to the theme of the account. On your site the theme stays inside the shadow root of the launcher (`data-made-cms-theme` on `<made-cms-launcher>`): your page and its `<html>` never change, also not in the frame of the edit mode.

## Logging in

Editors log in through one of two doors:

- **from the website:** the panel the tile opens, over the page they are on; once logged in, the page gets the edit bar;
- **with a direct link:** the login page at `/made-cms` (the `routes.prefix`), for an invitation mail or a bookmark. It opens for every visitor, also without the tile, and follows the theme this browser had last (see [Light or dark](#light-or-dark)), else the visitor's light or dark mode. Once logged in it ends at "Verder waar je was": the three pages and articles the editor changed last, of the screens they open, each opening the edit shell, with a link to the start page ("Waar wil je heen?" while they changed nothing yet). An editor who is already logged in lands there straight away.

Both doors take the same three steps:

1. their e-mail address;
2. a login code by mail (with a link that logs in the same browser), a passkey, or their password;
3. the code from the mail, or after a password the code from their authenticator app when they added one. A passkey needs no third step.

After a password login without an authenticator app, the panel offers to add one; "Instellen" opens Je account in a new tab. Once logged in, the page gets an edit bar with the name of the page, a link to the start page and the account menu behind the avatar, with the theme and the logout.

How it is protected:

- **A guard of its own.** The package registers the session guard `made-cms` (provider `made-cms`, model `Editor`) next to your guards. Logging in to the CMS never logs anyone in to your site, and logging out of the CMS keeps the rest of the session. Define `auth.guards.made-cms` yourself to override it, or rename it with `made-cms-package.auth.guard`.
- **No account enumeration.** Every e-mail address gets the same answer in the same time. The panel only greets an editor by name on a device that logged in with that address before (the encrypted `made_cms_editor` cookie, which never holds the plain address).
- **Codes and links are bound to the browser** that asked for them, work once, expire after `login_code.ttl_minutes` (10) and stop after `login_code.max_attempts` (5) wrong tries. A new code only replaces the code of the same browser, so nobody locks an editor out by asking for codes elsewhere. Opening the mail link only shows a confirmation page, so mail scanners never use it up. Codes are stored as an HMAC with your `APP_KEY`.
- **Equal time for every address.** A password login checks exactly one hash on every path, also for an unknown address: a stand-in hash made with your hash settings is kept in the cache.
- **Rate limits** on what was typed and where it comes from (an IPv4 address, or an IPv6 address per /64), never on whether an account exists:
  - `made-cms-package.login-code` (asking for a code): 3 per 10 minutes per address and network, 20 an hour per network, 10 an hour per address;
  - `made-cms-package.password`: 10 a minute per address and network, 30 a minute per network, 50 an hour per address;
  - `made-cms-package.login` (checking a code or the mail link): 10 a minute per address and network, 30 a minute per network;
  - `made-cms-package.two-factor`: 5 a minute per editor and network, 10 an hour per editor;
  - `made-cms-package.passkey` (checking a passkey): 10 a minute per address and network, 30 a minute per network, 50 an hour per address.

  A browser that logged in with the address before counts on its own for the limits per address, so someone who exhausts them cannot lock an editor out on their own device. An editor who runs into the limit of the password or the second factor can still log in with a code by mail. The limits and the stand-in hash need a cache store that is shared between your servers and survives a request.
- **Remember me** keeps an editor logged in for `auth.remember_days` (30) days.
- **Confirming it is you.** Changing the e-mail address, setting, changing or removing a password, and two-step verification, on Je account first asks the editor to confirm it is them when the login or the last confirmation is older than `auth.confirm_minutes` (15): with the password (and the code from the app or a recovery code when two-step verification is on) or with a code by mail. That code is bound to the browser, works once and follows the limits of a login code, and it can never log anyone in. A login with "remember me" does not count as confirmed. Confirming is limited too (`made-cms-package.confirm`: 5 a minute per editor, network and form, 20 an hour per editor; `made-cms-package.confirm-code`: 3 codes per 10 minutes per editor).
- **Passwords** have at least 12 characters (at most 72 bytes) and are not the name or e-mail address of the editor; there are no rules for digits or symbols. With `passwords.uncompromised` on (the default) a password in a known data breach is refused: only the first five characters of its SHA-1 hash go to Have I Been Pwned, never the password. Set it to `false` when the site may not call out.
- **Two-step verification** belongs to logging in with a password: after the password the editor types a code from an authenticator app, or one of the recovery codes when the phone is gone. An editor who logs in with a code by mail has the mailbox as second step already. It is turned on, managed and off on Je account only, never on a page of your site where the scripts of the site run along: a code to scan and a key to type over, then the recovery codes, which show once. The key is stored only when the code from the app is right; until then it stays, encrypted, in the session of that browser. An editor without the app logs in with a code by mail and turns it off there. Recovery codes are stored as hashes and each works once; new ones make the old ones stop working. Turning it on or off, new recovery codes and a used recovery code each send a mail.
- **A new or removed password logs out the other devices.** Setting, changing or removing it ends the sessions of the editor on every other device, and their "remember me", at the next request; the device that changed it stays logged in. The user of your site stays logged in. Removing the password also turns off two-step verification, which belongs to it; the editor then logs in with a code by mail. Every change sends one mail with what changed, when and on which device.
- **Changing the e-mail address.** On Je account the editor types the new address and gets a code there, which works `login_code.ttl_minutes` (10) minutes, `login_code.max_attempts` (5) times and only in that browser; only that code changes the address, and until then the old one keeps working. An address that has an account gets the same answer and no mail. The old address then gets a mail with a button "Dit was ik niet", which works `auth.email_undo_hours` (24) hours and once: it opens a page with a button that puts the old address back, logs out every device and takes away the password and two-step verification, so only the owner of the old mailbox can log in again, with a code by mail. Until it expires the address cannot change again and nobody else gets the old one, also not with `made-cms:editor`. Asking for a code is limited (`made-cms-package.email-change`: 3 per 10 minutes per editor, 20 an hour per network, 5 an hour per typed address). Changing the address of another editor comes with the screen Gebruikers en rollen; until then, when the link expired and an editor still lost the account, change `email` of their row in `cms_editors` and remove its `password`.
- **Passkeys.** An editor adds them on Je account only, after confirming it is them, at most 10, each with a name of their own (proposed from the browser and the device, such as "Safari op Mac"). Touch ID, Face ID, Windows Hello, a phone or a password manager holds it. In the panel and on the login page "Met passkey" asks the device right after the address; the device asks for a finger, a face or a pin, so no code from the app follows, and the login counts as confirmed and is remembered. The browser gets no list of passkeys: it shows the ones it holds for the site, and a passkey of another address, an unknown one or one whose counter went back gets the same answer. A passkey belongs to the host of `APP_URL` without `www.`, so one made on `example.org` works on `www.example.org` too, and the browser checks the origin against `APP_URL`, never the host of the request. Passkeys need https (or `localhost` while developing) and never work on an ip address: then the panel leaves the choice out and Je account says so. Adding or removing one sends a mail; renaming does not. "Dit was ik niet" removes every passkey of the editor, removing the password keeps them. Adding is limited (`made-cms-package.passkey-registration`: 10 a minute per editor and network, 30 an hour per editor).
- **Mail** goes out right after the response through your mail configuration, never through the queue, so the plain code is never stored. Set `MAIL_FROM_ADDRESS` and `APP_URL`: the link in the mail is built from `APP_URL`, never from the request. The sender name is "Made CMS" (`mail.from_name`); set `MADE_CMS_HELP_URL` to link to help with logging in. Publish the views (`made-cms-package-views`) to change the mail.

All CMS routes live under `routes.prefix` (default `made-cms`): the login page, the start page, the screens, the endpoints the launcher calls, the address a [form on the site](#a-form-on-the-site) goes to, the mail link and the launcher assets.

Config keys: `routes.prefix`, `auth.guard`, `auth.remember_days`, `auth.confirm_minutes`, `auth.email_undo_hours`, `passwords.uncompromised`, `login_code.length`, `login_code.ttl_minutes`, `login_code.max_attempts`, `mail.from_name`, `mail.help_url`, `two_factor.window` and `two_factor.recovery_codes`.

The edit bar names the page after its `<title>` without the site name; `<x-made-cms::meta>` sets the name of the page for it. Set a name of your own with:

```html
<meta name="made-cms:page" content="Trainingstijden">
```

The bar is 56px high and moves the page down by setting `padding-top` on `<html>`. A fixed header can use the `--made-cms-bar-height` variable that is set on `<html>` while the bar shows.

## Package Structure

The package is organised per bounded context. Each context holds its own actions, models, query builders, data objects and events:

```
src/
├── Access/     editors, roles and screens, login codes, passwords, authenticator apps and remembered devices
│   ├── Actions/    write operations, e.g. IssueLoginCode
│   ├── Builders/   custom Eloquent builders for reading, e.g. LoginCodeBuilder::active()
│   ├── Data/       immutable data objects
│   ├── Events/
│   └── Models/     plain table representations
├── Content/    pages, strips, publishing, the media library and the sitemap
│   ├── Strips/     the strip type definition API: StripType, the field types and the StripTypes catalogue
│   ├── PageTypes/  the page type definition API: PageType and the PageTypes catalogue
│   ├── Sitemap/    the sources of the sitemap, its xml and the patterns of robots.txt
│   ├── Attention/  the sources of what a page asks for attention
│   ├── Suggestions/ the sources of a proposed description in Google
│   ├── Actions/    e.g. RenderStrips, the strips of a page ready to render, and UploadMedia
│   └── ...
├── Forms/      forms, their fields, their state and who gets a submission
├── Console/    technical layer: artisan commands
├── Http/       technical layer: middleware (the launcher, page lookup), the Route::madeCms() macro (pages, sitemap.xml, robots.txt), the <x-made-cms::strips>, <x-made-cms::heading>, <x-made-cms::emphasis> and <x-made-cms::form> components, controllers grouped per context, the login session
├── Support/    context-free helpers: site name and url, the languages of the CMS and the site, QR code
└── CmsPackageServiceProvider.php
```

All package tables use the `cms_` prefix.

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Contributing

Thank you for considering contributing to Made Cms Package! Please review our [contributing guide](.github/CONTRIBUTING.md) to get started.

## Security Vulnerabilities

Please review [our security policy](.github/SECURITY.md) on how to report security vulnerabilities.

## Credits

- [Made](https://github.com/made-foryou)
- [All Contributors](../../contributors)

## License

Made Cms Package is open-sourced software licensed under the [MIT license](LICENSE.md).
