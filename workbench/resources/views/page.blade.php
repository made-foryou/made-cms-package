{{--
    A page of the CMS as a site renders it: every strip with its view in resources/views/strips. The main heading of the
    page comes from a strip (the hero), as on most sites; the footer has a fixed heading of the site itself. The header
    holds the main menu and the footer the footer menu (MADE-259), as a site reads them. The browser tests serve this
    page without the menus of the workbench (WorkbenchServiceProvider), so it stays as they know it. An article of the
    news (MADE-243) has its title as its main heading, with emphasis, under a link back to its overview page.
--}}
@php
    $showMenus = app(\Made\CmsPackage\Content\Menus\Menus::class)->has('footer');
    $mainMenu = $showMenus ? \Made\CmsPackage\Content\Actions\ListMenuPages::run()->roots : [];
    $footerMenu = $showMenus ? \Made\CmsPackage\Content\Actions\ListMenuPages::run('footer')->roots : [];
@endphp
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
        .hero__kop em, .kaart__titel em, .bericht__titel em { color: #b4532a; }
        .kruimelpad { margin: 1em 0 0; font-size: .9em; }
        .tekst > [data-heading-style="h2"] { font-size: 1.5em; }
        .tekst > [data-heading-style="h3"] { font-size: 1.17em; }
        .tekst h3, .tekst h4 { margin: 1.4em 0 .4em; }
        .tekst em { font-style: normal; color: #b4532a; }
        .tekst table { width: 100%; table-layout: fixed; border-collapse: collapse; overflow-wrap: anywhere; hyphens: auto; }
        .tekst th, .tekst td { padding: .4em .6em; border-bottom: 1px solid #dedbcd; text-align: left; vertical-align: top; }
        .menu { display: flex; flex-wrap: wrap; gap: .4em 1.2em; margin: 0; padding: 0; list-style: none; }
        .menu ul { margin: .2em 0 0; padding: 0 0 0 .8em; list-style: none; font-size: .9em; }
    </style>
</head>
<body>
    @if ($mainMenu !== [])
        <header>
            <nav aria-label="Hoofdmenu">
                <ul class="menu">
                    @foreach ($mainMenu as $item)
                        <li>
                            <a href="{{ $item->path?->value }}">{{ $item->title }}</a>
                            @if ($item->children !== [])
                                <ul>
                                    @foreach ($item->children as $child)
                                        <li><a href="{{ $child->path?->value }}">{{ $child->title }}</a></li>
                                    @endforeach
                                </ul>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </nav>
        </header>
    @endif

    <main>
        @if ($page->collection !== null)
            <article>
                <p class="kruimelpad"><a href="{{ $page->parent?->route?->path }}">{{ $page->parent?->title }}</a></p>
                <h1 class="bericht__titel"><x-made-cms::emphasis :text="$page->title" /></h1>
                <x-made-cms::strips :page="$page" />
            </article>
        @else
            <x-made-cms::strips :page="$page" />
        @endif
    </main>

    <footer>
        <h2>Contact</h2>
        <p>Made CMS Workbench</p>
        @if ($footerMenu !== [])
            <nav aria-label="Footermenu">
                <ul class="menu">
                    @foreach ($footerMenu as $item)
                        <li><a href="{{ $item->path?->value }}">{{ $item->title }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif
    </footer>
</body>
</html>
