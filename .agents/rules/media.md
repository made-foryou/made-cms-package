---
paths:
  - "**/*Media*"
  - "**/*media*"
  - "**/*Image*"
  - "**/*Crop*"
  - "**/*crop*"
  - "**/*Thumbnail*"
  - "**/*Svg*"
  - "**/*Upload*"
  - "**/*upload*"
  - "**/*share*"
  - "src/Content/Strips/Fields/File.php"
  - "resources/launcher/library.js"
---
# Media

Rules for the media library: files on the disk, versions, cropping, where a file is used, and the upload field, the picker and the library screen.

## Files

- Media belongs to `Content` (`Media`, `MediaFolder` one level deep). A strip stores the id of a file, so a file changes everywhere it is used; its alt text belongs to the file.
- Files reach the media disk only through Content Actions, through `Storage` and never `fopen` (`tests/Arch/WritingTest.php`); `CheckMediaDisk` runs when the library is first used, never while the app boots. `UploadMedia` takes a local path and a name, never an `UploadedFile`; `CheckUploadedMedia` reads the type from the contents (`finfo`) and an svg is kept only when it does nothing but draw (`CheckSvg`). `CheckSvg` reads every svg as UTF-8 whatever its declaration says, as a browser does, refuses one that is not in UTF-8 or names another encoding, and gives the drawing as it read it: the disk gets that drawing (`CheckedMedia::$drawing`), never the upload byte for byte, so it holds exactly what was checked, also for a new version. `DescribeUploadLimits` is the one place for what the library takes; a limit of php or the server is `media.errors.server_limit`, never the library's.
- Every file has a folder `media/{ulid}` that holds every version: the scaled photo, its private original (`original-{40 random}`), its thumbnail (`MakeThumbnail`, from the photo the site shows) and its narrower sizes (`MakeImageVariants`, `WriteImageVariants`). Every write takes its options from `MediaFileRole::writeOptions()`, never the visibility of the disk: the original private, everything a visitor opens public with an immutable cache header. Never write other bytes at an address a visitor opened: a crop, a new name and a new version write at a new address.
- A former file leaves the disk only through `RemoveReplacedMediaFiles` or `RemoveMediaVersionFiles` from `DB::afterCommit`, which keep every file the row holds by then; never delete a former path directly and never catch around `DB::transaction()` to remove files.
- A file has one version that waits to be put back (`cms_media.previous`, private as a whole); `ReplaceMedia` takes only a file of the same `MediaKind`, `RestoreMediaVersion` swaps the two. `DeleteMedia` deletes only what no page uses; there is no bin for media.
- A photo is cropped only by `CropImage`, always from its original (`CropArea::onOriginal()` is the one mapping back); the focal point is 0 to 1 of the photo that comes out, and only the focal point changing writes no file. The original never gets an address (`MakeOriginalPreview`, `no-store`; downloading streams it through the app).
- Only `SyncMediaUsage` writes `cms_media_usages` (from `ChangeDraft`, `ReplaceLinkDestination`, `RebuildLinks`, `SetPageShareImage`, `UpdateArticleListing`, `RebuildMediaUsage`); a link to a document is a place too, read from `cms_link_usages` (`LinkUsageBuilder::toFiles()`), so `SyncLinkUsage` runs first; package code that writes `strips`, `draft_strips`, `share_image_id` or `photo_id` elsewhere runs it in the same transaction. The places of a page itself (`UsageVersion::Page`, one `PagePlace` each: the share image and the photo of an article) come from its columns in `SyncMediaUsage::own()`. A file is in use while any row points at it, in any version, also of a hidden strip or of a deleted page until it is pruned. A place is named from the catalogue when shown (`ListMediaPlaces`), never stored, and the library leads from it to the edit shell (a strip), In de lijst (the photo of an article) or the card Delen (a share image) of its screen (`MediaResponse::placeLink()`); the files of a page come only from `ListPageMedia`. `MediaPlace::shownOnSite()` is the one rule for whether visitors see a place: only on a published page, so a file in the published version of an article taken off the site is "Niet meer in het concept" or not on the site (`MediaPlaceNote`), never "on the site".
- The url of a file comes only from `FindMedia`; nothing a visitor or the panel gets holds `path`, `original_path` or `thumb_path`. The CMS shows a file small through `thumb`, never `url`; a strip renders the photo, never the thumbnail. The lasting link of a file is `Support\MediaLink::url()` (`made-cms/file/{ulid}/{name}`, it follows every version).
- An `Image` field stores the id of a file and renders `{url, alt, width, height, focal, variants, srcset}` (`srcset` only by `MediaFile::srcset()`); a `File` field renders the lasting link as its `url`. Neither has a `default()`; a file that is gone renders `null` and `rules()` refuses it (`MediaChoice`).
- The share image of a page lies outside the draft: only `SetPageShareImage` writes it (`ShareImageRefusal::of()`), `DescribeShareImage` says which image a link shows and never throws, `MeasureShareImage` gives its warnings.
- A file is shown to the CMS through `Http\Cms\MediaDetails`; addresses of the library from another screen come from `Http\Cms\MediaLinks`. Uploading, an alt text, cropping and the list of the picker open for `Screen::Pages`, `Screen::News` or `Screen::Media` (the edit shell of a page or an article, Nieuw bericht and the library); managing the library (moving, folders, downloading, deleting) only for `Screen::Media`. Folders change only through `CreateMediaFolder`, `RenameMediaFolder` and `DeleteMediaFolder` (only an empty one).

## Upload field, picker and library

- There is one upload field, the same in the library, the picker and the edit shell: the partial `cms/partials/upload.blade.php` with `UploadField` (`make`, `image`, `images`, `file`, `replace`) and `upload.js`, which starts every `[data-upload]` itself, also one added later. It sends one file per request. Never build a second upload control.
- A host talks to a field only through events on it (`made-cms:upload-choose`, `-take`, `-folder`, `-target`, `-stop`, `-finish`; the field tells `made-cms:upload`, `-uploaded`, `-closed`) and never reaches into its rows. A host that leaves a field finishes it first with `made-cms:upload-finish`: never leave a field in "done" behind a closed dialog.
- One photo of the library chosen in a card or a step is the photo field: `Http\Cms\PhotoField`, the partial `cms/partials/photo-field.blade.php` and `share.js` on the element with `data-share` around it (the share image of a page or an article, the photo of an article in Nieuw bericht and in In de lijst). A screen with two photo fields (the screen of an article) includes the picker and the crop step once, after the cards; each field answers only to its own choice. It chooses with the picker, the upload field of one photo, a photo dragged onto it and the crop step, and sends with the form around it (`config.submit`); never build a second one. Its texts are one group in `lang/` with its warnings under `notices`; only a field that measures (`measures: true`) warns as a shared link shows the photo.
- The list of the library is one for the picker and the library (`cms/partials/media-browser.blade.php`, `media.js`, its templates in the partial, never a second markup). Files move only through `move()` of the list; the side column (`library.js`) stores a typed alt text before another file is chosen (`made-cms:media-choosing` with `wait()`).
- The picker and the crop step are native `<dialog>`s with `showModal()` inside `[data-edit-shell]`, opened with `made-cms:pick` and `made-cms:crop` on the dialog; a host never reaches into them. The crop step draws on a `<canvas>` from `createImageBitmap()`.
- The library confirms inline, never with `confirm()` or `prompt()`, and a message stays until it is closed or replaced, never on a timer.
