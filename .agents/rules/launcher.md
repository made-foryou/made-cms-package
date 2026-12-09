---
paths:
  - "resources/launcher/**"
  - "src/Http/Launcher/**"
  - "src/Http/Cms/Shell.php"
  - "src/Http/Cms/Menu.php"
  - "**/*Theme*"
  - "**/*Appearance*"
  - "**/*Account*"
  - "**/*Visitor*"
  - "lang/*/account.php"
  - "workbench/routes/web.php"
---
# Launcher, shell and theme

Rules for the launcher on the site, the shell of the CMS screens, the theme, the stylesheets and the account menu.

- The launcher (`resources/launcher/`: Blade under `made-cms-package-launcher`, css, js, fonts) is never published; its static assets are served by a whitelisted controller in a route group without middleware. Its visibility is UI only, never authorisation.
- CMS pages render in the shell (`resources/launcher/cms/`, `Http\Cms\Shell`, one Response class per page) with `cms.css` and `cms.js`: plain documents without a shadow root, sent `no-store`, `DENY` and `noindex`. Every screen has `#made-cms-titel` (`tabindex="-1"`).
- Hosts may run a strict CSP: no `style` attributes in markup (an svg fill is an attribute), no `blob:` addresses, stylesheets with the nonce.
- The theme (`Access\Enums\Theme`, `null` is Systeem) is written only by `ChooseTheme`; `DecideTheme` is the one rule for the theme a page shows and `Http\Launcher\Appearance::of()` the one look, written by the server into every document. The site itself, also in the frame of the edit shell, never follows the theme.
- A dark rule lives only in `cms-dark.css` or `launcher-dark.css`, loaded right after its stylesheet with the `media` of `Appearance`; never `prefers-color-scheme` or `[data-theme]` in `cms.css` or `launcher.css` (`tests/Unit/Launcher/DarkStylesTest.php`). A dark rule wins only on equal specificity. Every document that loads a stylesheet loads its dark file too.
- The account menu is one partial (`partials/account-menu.blade.php`) in the shell, the edit shell and the launcher on the site, a `details` that works without a script; what it says of an editor is `Visitor::profile()`, also the profile in the JSON of the launcher.
- The document scrolls, never a box in the shell: the header (`.kopbalk`) and the open menu stick, from 721px up the header too. Whatever else sticks to the top of the window sits under the header with `top: calc(var(--kop-boven) + …)`; `--kop-boven` is the height `cms.js` measures (`--kopbalk-hoogte`), `0px` on a phone, and is also the `scroll-padding-top`.
- A card that saves on its own with a plain form (Delen, De basis and In de lijst of an article) is a `form[data-unsaved]` with the partial `card-foot`: the one tracker in `cms.js` shows "Niet opgeslagen" while what the form sends differs from what it held, the server "Opgeslagen" right after saving and "Niet opgeslagen" after a refusal. Never a second tracker; without a script it is a plain form.
- `.sr-only` wins with `!important`. An svg element has no `hidden` property: use `toggleAttribute('hidden', …)`.
- A component that is not on a screen yet gets a page in the workbench (`workbench/routes/web.php`, above `Route::madeCms()`), where its browser test runs.
