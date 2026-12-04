---
paths:
  - "src/Content/Strips/**"
  - "src/Content/PageTypes/**"
  - "src/Http/Components/**"
  - "resources/views/components/**"
  - "**/*Strip*"
  - "**/*PageType*"
  - "**/*Emphasis*"
  - "**/*Heading*"
  - "workbench/app/Cms/**"
  - "lang/*/strips.php"
---
# Strips and page types

Rules for the strip types and page types a site defines, their fields, and how strips reach a visitor.

- A site defines strip types in `app/Cms/Strips` (extending `StripType`) with a fixed `key()` that is stored with the content, never derived from the class name, and page types in `app/Cms/PageTypes` (extending `PageType`: `key()` is `cms_pages.type`, `strips()`, `defaults()`). `StripTypes` and `PageTypes` are singleton catalogues that check every definition when built; a broken definition is a developer error and throws. A page without a type is an ordinary page (`null`).
- Definitions only describe: `StripType` and the immutable fields in `Content\Strips\Fields` (`final`, every setter returns a copy) derive rules, labels, defaults, stored and rendered values and summaries, but never write, dispatch events or use facades. Actions check strip content only through `CheckStripValues`.
- The order of the catalogue (`all()`) is its one rule: the categories of `strips.categories` in that order, the others by name, the types without one last, then by label. `preview()` is a file in the public folder; Http makes it `{url, width, height}` (`StripPreview::of()`).
- `ListAllowedStripTypes` is the one place for which types an editor can add; only adding is limited (changing the type of a page keeps every strip). A new strip is made only by `MakeStrip`, a copy only by `CopyStrip`.
- A field has a stored form (`normalize()`) and a rendered form (`render()`). A stored value is read in its current form (`$type->normalize()`) before it is checked again or compared, so a value a former field type stored never stops a publication; values an editor sends are checked as they come.
- A heading is a `Heading` field (`{text, tag}`); the site prints the tag from the value and styles it by class, never by tag. Only an editor who opens `Screen::MetaTags` chooses levels: Http hands `chooseLevels` to `UpdateStrip`/`RestoreStrip`, which otherwise keep the stored level (`StripType::keepLevels()`).
- Emphasis is `*…*` (`Content\Strips\Emphasis::PATTERN`, the same pattern in `edit.js`, `panel.js` and the README); the value keeps the asterisks, the view decides the `<em>`.
- Rendering trusts no stored value: `RichText::render()` cleans the HTML again as its last step (`RichTextParser`), and `Link::rendered()` only gives an address `LinkTarget` accepts.
- A `RichText` takes tables only with `->tables()`. Their one shape lives in `RichTextParser` (an optional header row, rows of cells, words with bold, italic and links in a cell) and `richHtml()` in `panel.js` builds the same; the server keeps the length of every row, because padding could make a short text huge, and only the panel pads. A table is no running text: `summary()`, `prose()` and the panel's `summary()` leave it out.
- A field never looks up a file or a link while rendering: `RenderStrips` and `DescribeStrip` read them once (`FindMedia`, `FindLinks`) and hand them to `render()`. `Field::places()` says which files a value holds, `StripType::linkPlaces()` where its links are.
- A new field type adds its `type()` and `details()` for `describe()`, a `<template data-field="…">` in `cms/edit.blade.php` and its control in `panel.js` (with `rendered()` for the frame and `summary()` for the title of an item), and its patch in `edit.js` when the frame can show it while an editor types; one that holds files overrides `places()`. A field with a stored form of its own (`Heading`, `Number`, `Money`) gives its default in that form from `getDefault()` and reads a value a former field type stored in `normalize()`.
- Visitors get strips only through `RenderStrips::run($page)` (published, or the working copy in the edit mode; visible, in order, catalogue types, `{id, type, ...fields}`); never hand `$page->strips` to a view or prop. Which strips a visitor sees is `ListShownStrips`.
- Blade components for the site live in `Http\Components` under the namespace `made-cms`. A strip view sets `data-cms-strip` (required) and `data-cms-field`/`data-cms-items` (optional); the package only promises the id.
