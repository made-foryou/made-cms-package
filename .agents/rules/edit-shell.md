---
paths:
  - "resources/launcher/edit.js"
  - "resources/launcher/panel.js"
  - "resources/launcher/structure.js"
  - "resources/launcher/headings.js"
  - "resources/launcher/bar.js"
  - "resources/launcher/cms/edit.blade.php"
  - "**/*EditPage*"
  - "**/*EditExit*"
  - "**/DraftResponse.php"
  - "**/StripResponse.php"
  - "**/PageStripsResponse.php"
  - "**/DescribeStrip.php"
  - "**/ListEditableStrips.php"
---
# Edit shell

Rules for the edit shell: the site in its frame, the side panel, the opbouw, Koppen and the bar.

- The edit shell (`made-cms/pages/{page}/edit`) frames the site in the edit mode. `edit.js` (the frame), `panel.js` (the side panel), `structure.js` (the opbouw), `headings.js` (Koppen), `bar.js` (the bar) and `link-picker.js` (the picker of a link) talk only through `made-cms:*` events on `[data-edit-shell]`, each with slots under a prefix of its own (`bar-*`, `head-*`, `structure-*`, …), because the panel takes the first `[data-slot]` of the shell.
- The panel builds its controls from `StripType::describe()` (`DescribeStrip`) and saves with fetch and JSON: always every field to `UpdateStrip`, the visibility to `SetStripVisibility`; a refusal is the 422 of the Action, keyed by field path. Undo is session state of the panel and the opbouw; there is no undo on the server.
- The panel mirrors `ShownFields` in `shownKeys()` from `show_when` in `describe()` and only toggles `hidden` on the controls (`applyShown()` after `render()` and after a choice changes); it never draws the panel again for it, so the focus stays on the choice. A hidden value stays in the session state of the strip and goes along with every save, which the server wipes; the panel takes back only the ids of items, so switching back during the session brings the text back. What the panel counts or names (the title of an item, the fields a new strip asks for, the first field of an item, `focusIn()`) skips a hidden field.
- The only change `edit.js` makes to the site is patching `[data-cms-field]`: the single text node (`nodeValue`), an `href`, the HTML of rich text or an `<img>` outside a `<picture>`, never `textContent`, `innerHTML` of a text or the element itself, so React and Vue keep it. What it cannot patch marks the strip stale, and its save reloads the frame at the place of the editor (`reloadFrame()`).
- The large window ("Vergroten", one `dialog[data-expand]` in the shell) hangs in the `.veld` of the field it opens and takes its parts along, so they never leave the field: its `focusout`, the item it is in and `render()` keep working. The panel finds the parts of a control through the references it keeps (`element.input`, `element.error`), never through their place; closing the window is leaving the field.
- The kind of text in rich text (the first button of its toolbar) follows `blocks` and `heading_map` from `describe()` and changes blocks through `formatBlock`, so the browser's undo takes it back; it is off where the selection touches a list or a table. Which rich text takes sub-headings comes from the server (`StripType::headingTexts()`, `heading_texts`): Koppen opens that text at its n-th heading (`nth`, `element.toHeading()`), because a sub-heading has no field of its own.
- A choice from a list in the panel (the level and the style of a heading, the kind of text in rich text) runs on the one `listChoice()`, with its keys, `focusout` and `mousedown`; a new one never copies it. The style of a heading (only with `styles`) is for every editor, the level only with `heading_levels`; both keep the other key of the value (`headingValue()`).
- `edit.js` patches a heading only while its element and its `data-heading-style` are what the value says, else the strip goes stale. Koppen reads the style from that attribute and says "H2 als H3", but its badge, indentation and signals stay on the element.
- A table in rich text changes on the DOM of the editor, not through `execCommand` (only inserting and pasting do), so the browser's undo skips a change of rows or columns; "Ongedaan maken" takes it back. The table line (`data-slot="table"`) follows the caret and the panel remembers the last cell, so its buttons work while they have the focus. Tab and Shift+Tab go from cell to cell and leave the table at its first and last cell, never a trap; Enter goes to the cell below.
- A link in rich text is chosen with the picker (`chooseLink()`, `linkDrawer()`, shared with the field Link). In the editor every `<a>` has an `href` (`giveAddresses()`, `#` for a page): without one the browser takes it for no link. The value leaves it out. A new link goes through `createLink` or `insertHTML` and removing through `unlink`, so the browser's undo works; another destination changes the DOM, which only "Ongedaan maken" takes back. The link line (`data-slot="link"`) follows the caret as the table line does. Both move the text, so after a click they wait until it can no longer be a double click (`DOUBLE_CLICK`).
- In the frame a link in rich text gets the address a visitor opens, or only its words (`renderedLinks()`); only the server knows the address of an article (`href` of `LinkTargetResponse`), and until the panel has it the strip is stale.
- The opbouw lists every strip of the working copy in stored order (`ListEditableStrips`, hidden strips and unknown types too), so its place is the position the strip Actions take. A strip in a list is summed up by `StripType::summary()`. Which fields are a heading comes from the server (`StripType::headings()`); the headings themselves only from the frame.
- Before publishing, discarding, removing a strip or leaving, the bar and the opbouw wait for the panel (`made-cms:flush`). `flush()` never drops anything silently: it stores a typed alt text, tries an unreachable save again and reports what it could not store. Where an editor lands is `DecideEditExit`; leaving never publishes by itself.
