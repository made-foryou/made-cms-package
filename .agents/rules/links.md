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
  - "lang/*/links.php"
---
# Links

Rules for link destinations, where links are used and the check of the links of a site.

- A link goes to a destination stored once in `cms_links` by its `target_key`; only `ResolveLink` writes one (`insertOrIgnore`, then a read). `LinkTarget::from()` is the one place that reads and normalises a destination; an address of the site that is exactly a page becomes that page. `page_id` is `nullOnDelete`: the destination stays, as broken.
- A `Link` field stores `{"link": id}` with `new_tab` and `rel` only where the place differs from its destination. `ResolveLinks` makes every link a destination (inside `ChangeDraft`), `ExpandLinks` gives them back as the panel sends them, so the panel never sees a destination id.
- Only `SyncLinkUsage` writes `cms_link_usages`, only the difference; `made-cms:links` (`RebuildLinks`) builds it again and a second run changes nothing.
- `LinkStanding::of()` is the one rule whether a visitor reaches a destination (`isBroken()`), `LinkScope::of()` where it takes a visitor. Only `RecordLinkCheck` writes what a check found (an address on another site breaks after `FAILURES_TO_BREAK` failures in a row). `CheckLinks` is the nightly round (`made-cms:links:check`, in the command, no queue) through `Support\HttpProbe`, never `localhost` or a private network unless it is the site itself (its host on the port of `app.url`, or on 80 or 443 when the site runs on one of those). `HttpProbe` looks up every host (`Support\HostAddresses`, which a test swaps with `resolveUsing()`), refuses a step when one of its addresses is not public, pins the connection to those addresses (`CURLOPT_RESOLVE`) and follows redirects itself; never let Guzzle or curl follow one.
- The picker of a link is one `dialog[data-link-picker]` in the edit shell (`link-picker.js`): the panel opens it with `made-cms:choose-link` and asks it with `made-cms:describe-link` what to say on the button of a link, so one script talks to the server. What a destination is, its default, its check and its other places comes only from `DescribeLinkTarget` (`pages.links.target`), the articles from `ListArticleChoices`. It hands back `new_tab` and `rel` only where they differ from that default, and `ResolveLinks` decides that again.
- `ReplaceLinkDestination` is the one way to send every place of a destination to another (both versions of every page, in the bin too, and the redirects to it), without publishing. What points at a page is `ListPageReferences`, at several destinations `ListLinkReferences`, the links of a page `DescribePageLinks`.
