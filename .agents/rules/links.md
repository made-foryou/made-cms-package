---
paths:
  - "src/Content/**/*Link*"
  - "src/Console/**/*Link*"
  - "tests/**/*Link*"
  - "**/*LinkTarget*"
  - "**/*BrokenLink*"
  - "**/*HttpProbe*"
  - "**/*HttpAnswer*"
  - "src/Content/Strips/Fields/Button.php"
  - "src/Content/Strips/Fields/RichText.php"
  - "src/Content/Strips/RichText*"
  - "resources/launcher/link-picker.js"
  - "lang/*/links.php"
  - "src/Http/**/Links*"
  - "src/Http/Cms/LinkWords.php"
  - "resources/launcher/cms/links/**"
---
# Links

Rules for link destinations, where links are used and the check of the links of a site.

- A link goes to a destination stored once in `cms_links` by its `target_key`; only `ResolveLink` writes one (`insertOrIgnore`, then a read). `LinkTarget::from()` is the one place that reads and normalises a destination; an address of the site that is exactly a page becomes that page. A document of Media is a destination of its own (`{"file": id}`, `LinkKind::File`, `media_id`), only a document; `MatchAddressToFile` makes its lasting link that document, in `ResolveLinks` and `DescribeLinkTarget` only, so a redirect keeps its address. A strip on a page is one too (`{"page": id, "strip": id}`, `LinkKind::Strip`, `page_id` and `strip_id`): it renders as the path of the page with the anchor of the strip, and only a published, visible strip of a catalogue type counts (`StripPresence`, read by `LinkStanding` and `LinkDestinations`); `MatchAddressToStrip` makes an address with an anchor of that page (`/pad#anker`, the full address of the site, or a bare `#anker` on the page of the link) that strip, in the same two places. `page_id` and `media_id` are `nullOnDelete`: the destination stays, as broken.
- A `Link` field stores `{"link": id}` with `new_tab` and `rel` only where the place differs from its destination. `ResolveLinks` makes every link a destination (inside `ChangeDraft`), `ExpandLinks` gives them back as the panel sends them, so the panel never sees a destination id.
- A link in a `RichText` is a destination as in a `Link`: stored `<a data-cms-link>`, to and from the panel `<a data-cms-page>` (with `data-cms-strip-id` for a strip), `<a data-cms-file>` or `<a href>`, for a visitor `href`, `target` and `rel` (`Link::rendered()`), or only its words. `Content\Strips\RichTextLinks` is the one place that reads an `<a>` as the value of a link and writes it back, always with its attributes in one order, so a conversion is never a change of the draft; `linkIn()` and `linkAttributes()` in `panel.js` do the same. An `<a>` without an address becomes its words; an address that can be no destination stays as typed and is never refused. Its place is `{field}.{destination}.{n}`, the n-th link to that destination in the text, with its words as `LinkTextSource::Text`: a new link before it moves no other place.
- Only `SyncLinkUsage` writes `cms_link_usages`, only the difference; `made-cms:links` (`RebuildLinks`) builds it again and a second run changes nothing.
- `LinkStanding::of()` is the one rule whether a visitor reaches a destination (`isBroken()`), `LinkScope::of()` where it takes a visitor. Only `RecordLinkCheck` writes what a check found (an address on another site breaks after `FAILURES_TO_BREAK` failures in a row). `CheckLinks` is the nightly round (`made-cms:links:check`, in the command, no queue) through `Support\HttpProbe`, never `localhost` or a private network unless it is the site itself (its host on the port of `app.url`, or on 80 or 443 when the site runs on one of those). `HttpProbe` looks up every host (`Support\HostAddresses`, which a test swaps with `resolveUsing()`), refuses a step when one of its addresses is not public, pins the connection to those addresses (`CURLOPT_RESOLVE`) and follows redirects itself; never let Guzzle or curl follow one.
- The picker of a link is one `dialog[data-link-picker]` in the edit shell (`link-picker.js`): the panel opens it with `made-cms:choose-link` and asks it with `made-cms:describe-link` what to say on the button of a link, so one script talks to the server. What a destination is, its default, its check and its other places comes only from `DescribeLinkTarget` (`pages.links.target`), the articles from `ListArticleChoices`, the documents from the list of Media (`media.files`, `kinds[]=document`). Its upload field is the one of Media (`UploadField::file()`), finished before the picker closes. It hands back `new_tab` and `rel` only where they differ from that default, and `ResolveLinks` decides that again.
- `ReplaceLinkDestination` is the one way to send every place of one or more destinations to another (both versions of every page, in the bin too, and the redirects to them that can end there), without publishing; removing a page sends its links and the links to its strips in one round (`LinkBuilder::leadingTo()`). `ReplaceLink` is "Vervang" of the screen Links: it alone decides which destination a visitor reaches instead (`LinkReplacementRefusal`), and lets the places follow the new default (`keepsOpening: false`); removing and forwarding keep how a place opened. What points at a page is `ListPageReferences`, at several destinations `ListLinkReferences`, the links of a page `DescribePageLinks`.
- The places of a destination or a page come only from `ListLinkPlaces` (both versions, a place once, never a page in the bin), also for the picker. A place differs only when it really opens another way than its destination; what it stored stays, also while the default happens to be the same. `CheckLinkTextVague` is the one rule for a text that says nothing.
- The screen Links reads all at once with `OpenLinksOverview` in a fixed number of queries; its address is `LinksAddress`, what a destination is called `LinkWords` (the picker says the same), the version of a place `PlaceNote` (as Media). `UpdateLinkDefaults` writes only the destination, never a page. A round over every address runs only between `StartLinkCheck::claim()` and `release()`, from the screen after the answer and from the command.
