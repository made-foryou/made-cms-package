---
paths:
  - "**/*Meta*"
  - "**/*Google*"
  - "**/*google*"
  - "**/*Attention*"
  - "**/*Suggest*"
  - "**/*Sitemap*"
  - "**/*sitemap*"
  - "**/*Robots*"
  - "**/Alt*"
  - "**/*AltText*"
  - "**/*Decorative*"
  - "**/*WithoutAlt*"
  - "**/*AddressHit*"
  - "**/*VisitSource*"
  - "**/*NotFound*"
  - "**/*ServedAddress*"
  - "resources/launcher/cms/alt/**"
  - "resources/launcher/cms/meta/**"
  - "lang/*/alt.php"
  - "lang/*/meta.php"
---
# Findability

Rules for how Google sees a page, what a page asks for attention, proposals, the overviews of work, alt texts, the sitemap, robots.txt and the traffic counts.

- How Google sees a page (`meta_title`, `meta_description`, `in_sitemap`, `indexable`) lives on `cms_pages` outside the draft, written only by `UpdatePageMeta`. `MeasureMeta` and `MeasurePageMeta` are the one measure (60 and 155 characters), `MakeFallbackTitle` the title without one of its own, `MakeGoogleTitle` the title Google gets, `MakeFallbackDescription` the description of an article without one of its own (its summary, else `TakeOpeningSentences`), `MakeGoogleDescription` the description Google gets, `NotShownInGoogle::of()` whether Google shows a page, `DescribePageMeta` the meta of a page (the canonical absolute from `app.url` with the prefix of its route group through `ServedAddress`) and `Http\Site\PageHead` what the site prints (`<x-made-cms::meta>`, `toArray()` for Inertia): the meta, and for an article `og:type` `article`, its moments, its category and the structured data, from `DescribeArticleHead`, with the author a visitor sees (`FindShownAuthor`) named through `NameEditors`. The json of the structured data escapes `<`, `>`, `&` and `'`, so a title never closes its script. `DescribeShareImage` is the one image of a shared link: the share image, else the photo of an article, else the default of the site (`FindDefaultShareImage`).
- What a page asks for attention is worked out when asked, never stored: `ListPageAttention` for one page, `ListAttentionByPage` for a list (everything loaded once, no query per page). A point is an `AttentionSource` in `Content\Attention` (`final readonly`, reads only, listed in the provider) that knows the other pages only through `AttentionContext`, and how the page does in Google only through `AttentionContext::measureOf()`: `MakeAttentionContext` measures every page once (`MeasurePageMeta`) and a source never measures a page itself. `ListPageAttention` makes the context of one page from the other pages Google shows plus the page itself, because the row of `forMeta()` lacks what the description of an article needs. Where an action leads is `Http\Cms\AttentionActions`, without a link when the editor lacks the screen; the screen of the page (`PageScreen::of()`) decides who gets the edit shell. An article asks for a description (`MetaDescriptionMissing`, leading to In de lijst) only while Google gets none, no summary and no text, and then `ArticleSummarySource` stays silent, so it never asks twice. `AttentionReason::showsInLists()` is the one rule of what a list shows: an article asks for its photo and its summary (`ArticlePhotoSource`, `ArticleSummarySource`) and for its changes waiting in a draft (`StaleDraftSource`, `UnpublishedChanges` until the stale days make it `StaleDraft`) only on its screen.
- Proposals (a description, an alt text, a redirect destination) come only from their `Suggest*` Action and its sources in `Content\Suggestions` (`final readonly`, read only, listed in the provider); an AI joins as a source of its own (#98).
- Every overview reads one Action (`OpenMetaOverview`, `OpenAltOverview`, `OpenSitemapOverview`, `OpenRedirectsOverview`). A round of work lives in the address; saving is a plain form that goes on to the next point at `#made-cms-afwerken` (`MetaRedirect`, `AltRedirect`, …), where the panel says once what it saved, never the notice at the top of the shell.
- An article is a page of the site to every overview. `ListMetaRows` and `ListSitemapRows` give the articles after the pages, newest first; `PageKind` (`MetaRow::kind()`, `MetaRows::ofKind()`) narrows the Meta-overzicht, its round included, and only `MetaLinks` puts it in the address (`soort=paginas|berichten`). A former address leads a dead door to an article (`RedirectSuggestionContext::$articles`); a name or an address above never does, so hundreds of articles never crowd those proposals.
- `MeasureAltText` is the one standing of an alt text ("only the file name" counts on Alt-teksten only). A decorative image (`decorative`, `alt` null) is set only by `MarkImageDecorative` and lifted by `UpdateAltText` or `UnmarkImageDecorative`; `MediaBuilder::withoutAlt()` is the one rule of "without an alt text". Where another screen sends an editor to fill one in is `Http\Cms\MissingAltLinks`.
- Only `BuildSitemap` builds a sitemap (per prefix, from `SitemapSources`; it stores nothing when nothing changed, so `Last-Modified` moves only with the content). `RebuildSitemaps` follows the page events that change it under one `defer()` name; a new such event joins its list in the provider, and an Action whose screen reads the sitemap right after builds it at once. `SitemapStanding::of()` is the one rule whether a page is in it.
- robots.txt is `MakeRobotsTxt` and never fails (Google stops crawling on an error). Its rules (Disallow only) come from config and `cms_robots_rules`, both only through `ListRobotsRules`; only `AddRobotsRule` and `RemoveRobotsRule` write them, with the guard rails of `FindRobotsRuleConflicts`. A page Google may not show gets noindex, never a Disallow.
- Traffic is counted only by `RecordAddressHit`: counts per address, day, outcome and source, never an ip address, user agent, cookie or the moment of a single visit (`CreateCmsAddressHitsTableTest`), and nothing for an editor in the edit mode or the preview or for the link check of the site itself. At an address bots look for it notes no dead door and counts no 404 (`CheckBotPath`, the one rule of such an address, anywhere in it); `made-cms:prune` (`PruneAddressHits`) removes those it noted before, ignored or not. `DetermineVisitSource` is the one rule for where a visit came from; a referrer is kept only when it is an address of the site. Http counts through `Http\Routing\AddressHits` after the answer; counts are read only through the scopes of `AddressHitBuilder`, dead doors through `NotFoundPathBuilder::listed()`. `made-cms:prune` drops counts before `address_hits.keep_days`.
