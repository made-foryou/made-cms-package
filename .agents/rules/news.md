---
paths:
  - "**/*Collection*"
  - "**/*Article*"
  - "**/*Overview*"
  - "**/*PageScreen*"
  - "**/*TreePage*"
  - "**/Cms/Collections/**"
---
# News

Rules for the collections of a site, their articles and the overview page that lists them.

- A site defines at most one collection: a class in `app/Cms/Collections` that extends `Content\Collections\Collection`, the page type of its articles (`PageTypes::check()` checks it) plus `overviewType()`, the key of a page type of the site. `PageTypes::discover()` skips a collection; `Collections` is the singleton catalogue and throws `InvalidCollection` for a second one or an overview type the site does not define.
- An article is a row of `cms_pages` with `collection` (the key, which never changes once an article uses it) and its overview page as `parent_id`. Its address is that of the overview page plus its slug and changes only through `RewritePagePaths`, like any page. It never moves, never gets a page type, a menu or tags and is never copied (`ArticleNotInTree`), and it is never a parent (`FindParentPage`).
- The tree is `PageBuilder::inTree()`: every read that lists, places or renumbers the pages of the tree uses it (`ListPages`, the siblings in `CreatePage`, `MovePage`, `UpdatePage`, `DuplicatePage`, `RestorePage` and `DeletePage`, the sitemap, the attention). `RewritePagePaths` and the check on children in `DeletePage` see every child, articles too. Only `OpenRedirectsOverview` reads `ListPages(articles: true)`, for the destinations of redirects, and hands the screen `PageTree::withoutArticles()`.
- `FindOverviewPage` is the one place that says which page lists the articles (the page of the tree with the overview type, the lowest id). `ListOfferedPageTypes` is the one rule for the types a page can get; `CheckOverviewType` refuses what it holds back (`OverviewPageTaken`) in `CreatePage`, `UpdatePage` and `RestorePage`, and a copy of the overview page gets no type. No lock: two editors who give the type at the same moment is negligible, and the lowest id wins.
- While articles hang under it, the overview page keeps its type and stays (`PageHasArticles`, checked before `PageHasChildren`); `DescribePageRemoval` counts them in `PageRemoval::$articles`.
- `ListAllowedStripTypes::run($page)` follows the collection of an article; an article of a collection the site dropped takes every strip type.
- The screen of a page is `Http\Cms\PageScreen::of()`: Pages for the tree, News for an article. `EnsurePageScreenAccess` guards the routes of the edit shell with it, `ResolvePage` decides the edit mode with it after `FindPage`, `InjectLauncher` the link Bewerken, and `EditPageResponse`, `EditExits` and `DraftResponse` the way back (`PageScreen::url()`, the texts `cms.edit.{screen}`). The other `pages/{page}` routes carry `EnsureTreePage`, so an article gets 404 there. The routes of the media that the edit shell uses open for the pages, the news and the media.
- The title of an article may hold emphasis (`*woord*`); whatever names a page outside a view (`MakeFallbackTitle`, the meta `made-cms:page`) uses `Emphasis::plain()`, and the slug made from the title leaves the asterisks out.
- The fields of an article (`author_id`, `author_shown`, `dated_at`, `summary`, `photo_id`) hold outside the draft and the versions. Only `UpdateArticleBasics` (title and address through `UpdatePage`, plus the author) and `UpdateArticleListing` (photo and summary) write them, each a card at once, and both refuse a page of the tree (`NotAnArticle`); only `PutDraftLive` writes `dated_at`, at the first publication. Content holds the author as an editor id: Http checks that it is an editor and names it (`Http\Site\Article`, through `NameEditors`).
- `ArticleSummary` is the one rule for a summary (squished, at most `MetaField::Description->limit()`). The photo refuses what `ShareImageRefusal::of()` refuses, as a shared link to the article will show it.
- The site gets an article only through `DescribeArticle` (ids and facts) and `Http\Site\Article::of()` (with the name and the date in `app.timezone`). Its text follows `PickStripVersion`, as `RenderStrips` does; an article without a summary shows `TakeOpeningSentences`, the one rule for the opening of a text, which the description of Google (`PageTextDescriptionSource`) uses too. The site works out the reading time from `words`.
- Articles are not yet in `sitemap.xml`, the Meta-overzicht, Alt-teksten, the link picker, the places of a file or the bin; each of those takes them in at once, with their place "Nieuws › titel". A redirect to an article works and its standing is known.
