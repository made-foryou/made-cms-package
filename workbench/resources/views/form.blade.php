{{--
    A page of a site with a form of the CMS (<x-made-cms::form>), styled by its classes alone, and the same form a second
    time at a place of its own, as a footer holds it. The room above an input an answer goes back to (scroll-margin-top)
    keeps its label in view, as the README advises.
--}}
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Formulier</title>
    @if ($styled)
        <style>
            body { max-width: 560px; margin: 0 auto; padding: 24px; font: 16px/1.5 system-ui, sans-serif; color: #1c1b17; }
            footer { margin-top: 64px; padding-top: 24px; border-top: 1px solid #dedbcd; }
            .made-cms-form, .made-cms-form :is(input, textarea, select) { scroll-margin-top: 96px; }
            .made-cms-form__field { margin: 0 0 20px; padding: 0; border: 0; }
            .made-cms-form__label { display: block; margin-bottom: 4px; padding: 0; font-weight: 600; }
            .made-cms-form__optional { color: #5e5b4f; font-weight: 400; }
            .made-cms-form__field :is(input:not([type="radio"], [type="checkbox"]), textarea, select) { box-sizing: border-box; width: 100%; padding: 8px 10px; border: 1px solid #8b8776; border-radius: 6px; background: #fff; font: inherit; }
            .made-cms-form__field--email .made-cms-form__label:not(:first-child) { margin-top: 12px; }
            .made-cms-form__field--number input { width: 8em !important; }
            .made-cms-form__unit { margin-left: 8px; }
            .made-cms-form__option { display: flex; gap: 8px; align-items: baseline; margin: 4px 0; }
            .made-cms-form__help, .made-cms-form__counter { margin: 4px 0 0; color: #5e5b4f; font-size: .9em; }
            .made-cms-form__message { margin: 4px 0 0; color: #a3260f; font-weight: 600; }
            .made-cms-form [aria-invalid="true"]:not([type="checkbox"], fieldset) { border-color: #a3260f; }
            .made-cms-form__notice, .made-cms-form--closed, .made-cms-form--sent { padding: 12px 16px; border-radius: 6px; background: #f3f1e8; }
            .made-cms-form__submit { padding: 10px 20px; border: 0; border-radius: 6px; background: #b4532a; color: #fff; font: inherit; font-weight: 600; }
            .made-cms-form dd { margin: 0 0 8px; }
        </style>
    @endif
</head>
<body>
    <main>
        <h1>Stuur ons een bericht</h1>
        <p>We lezen alles wat binnenkomt en antwoorden binnen twee werkdagen.</p>
        <x-made-cms::form :key="$key" />
    </main>
    <footer>
        <h2>Contact</h2>
        <x-made-cms::form :key="$key" place="voettekst" />
    </footer>
</body>
</html>
