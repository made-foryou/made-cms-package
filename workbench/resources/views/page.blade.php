{{--
    A page of the CMS as a site renders it: every strip with its view in resources/views/strips. The main heading of the
    page comes from a strip (the hero), as on most sites; the footer has a fixed heading of the site itself.
--}}
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <x-made-cms::meta :page="$page" />

    {{--
        A site rendered in the browser (Inertia, React without ssr) has no strips yet when the page has loaded, and then
        scrolls by itself, smoothly, to a place it remembered. The key werkbank.laat in sessionStorage makes this page
        such a site from its next load, for the browser tests of the edit shell and to try it by hand.
    --}}
    <script>
        if (sessionStorage.getItem('werkbank.laat') !== null) {
            history.scrollRestoration = 'manual';
            document.documentElement.toggleAttribute('data-laat', true);
            document.documentElement.style.scrollBehavior = 'smooth';

            addEventListener('load', () => setTimeout(() => {
                document.documentElement.removeAttribute('data-laat');
                setTimeout(() => scrollTo(0, 0), 50);
            }, 100));
        }
    </script>
    <style>
        [data-laat] main { display: none; }
        .hero__kop em, .kaart__titel em { color: #b4532a; }
        .tekst > [data-heading-style="h2"] { font-size: 1.5em; }
        .tekst > [data-heading-style="h3"] { font-size: 1.17em; }
        .tekst h3, .tekst h4 { margin: 1.4em 0 .4em; }
        .tekst em { font-style: normal; color: #b4532a; }
        .tekst table { width: 100%; table-layout: fixed; border-collapse: collapse; overflow-wrap: anywhere; hyphens: auto; }
        .tekst th, .tekst td { padding: .4em .6em; border-bottom: 1px solid #dedbcd; text-align: left; vertical-align: top; }
    </style>
</head>
<body>
    <main>
        <x-made-cms::strips :page="$page" />
    </main>

    <footer>
        <h2>Contact</h2>
        <p>Made CMS Workbench</p>
    </footer>
</body>
</html>
