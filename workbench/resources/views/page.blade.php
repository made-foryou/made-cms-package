{{--
    A page of the CMS as a site renders it: every strip with its view in resources/views/strips. The main heading of the
    page comes from a strip (the hero), as on most sites; the footer has a fixed heading of the site itself. The header
    holds the main menu and the footer the footer menu (MADE-259), as a site reads them. The browser tests serve this
    page without the menus of the workbench (WorkbenchServiceProvider), so it stays as they know it. An article of the
    news (MADE-243) has its title as its main heading, with emphasis, under a link back to its overview page, and above
    its strips its date, author, reading time, photo and summary (MADE-244, Http\Site\Article), the reading time from
    the number of words at 200 a minute. Its breadcrumb is the page it hangs under, a link while that page is published,
    and the main menu marks that page as the current one.

    The overview page of the news (MADE-249) shows its own strips and below them the articles the route hands it
    ($news, a paginator of Http\Site\Article): on its first page the planned ones as "Binnenkort" (title, moment and
    photo, never a link), then a card per article, a featured one (MADE-250) first and marked, and the way to the newer
    and the older articles. Above the list a pill per category that has articles filters it (MADE-251, ?categorie=,
    Http\Site\Category), and an article names its category, a link to the list filtered on it.
--}}
@php
    $showMenus = app(\Made\CmsPackage\Content\Menus\Menus::class)->has('footer');
    $mainMenu = $showMenus ? \Made\CmsPackage\Content\Actions\ListMenuPages::run()->roots : [];
    $footerMenu = $showMenus ? \Made\CmsPackage\Content\Actions\ListMenuPages::run('footer')->roots : [];
    $article = $page->collection === null ? null : \Made\CmsPackage\Http\Site\Article::of($page);
    $current = $article?->overview['id'] ?? $page->id;
    $news ??= null;
    $planned ??= [];
    $categories = array_values(array_filter($categories ?? [], static fn (\Made\CmsPackage\Http\Site\Category $category): bool => $category->articles > 0));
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
        .bericht__gegevens { margin: 0 0 1em; color: #5e5b4f; font-size: .9em; }
        .bericht__foto { display: block; width: 100%; max-width: 760px; height: auto; }
        .bericht__samenvatting { max-width: 760px; font-size: 1.15em; }
        .nieuws { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 24px; margin: 0; padding: 0; list-style: none; }
        .nieuws__foto { display: block; width: 100%; height: auto; aspect-ratio: 3 / 2; object-fit: cover; }
        .nieuws__titel { margin: .3em 0; font-size: 1.15em; }
        .nieuws__titel em { font-style: normal; color: #b4532a; }
        .nieuws__datum, .nieuws__binnenkort { color: #5e5b4f; font-size: .9em; }
        .nieuws__uitgelicht { margin-right: .6em; color: #b4532a; font-size: .9em; font-weight: 600; }
        .nieuws__paginas { display: flex; gap: 1.2em; margin: 2em 0; }
        .nieuws__filter ul { display: flex; flex-wrap: wrap; gap: .5em; margin: 0 0 1.5em; padding: 0; list-style: none; }
        .nieuws__filter a { display: inline-block; padding: .3em .9em; border: 1px solid #dedbcd; border-radius: 999px; color: inherit; text-decoration: none; }
        .nieuws__filter a[aria-current="page"] { border-color: #b4532a; background: #b4532a; color: #fff; }
        .nieuws__categorie { margin-right: .6em; color: #b4532a; font-size: .9em; font-weight: 600; text-decoration: none; }
        .bericht__gegevens .nieuws__categorie { margin-right: 0; }
        .menu [aria-current="page"] { font-weight: 700; }
    </style>
</head>
<body>
    @if ($mainMenu !== [])
        <header>
            <nav aria-label="Hoofdmenu">
                <ul class="menu">
                    @foreach ($mainMenu as $item)
                        <li>
                            <a href="{{ $item->path?->value }}" @if ($item->id === $current) aria-current="page" @endif>{{ $item->title }}</a>
                            @if ($item->children !== [])
                                <ul>
                                    @foreach ($item->children as $child)
                                        <li><a href="{{ $child->path?->value }}" @if ($child->id === $current) aria-current="page" @endif>{{ $child->title }}</a></li>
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
        @if ($article !== null)
            <article>
                @if ($article->overview !== null)
                    <p class="kruimelpad">
                        @if ($article->overview['href'] !== null)
                            <a href="{{ $article->overview['href'] }}">{{ $article->overview['title'] }}</a>
                        @else
                            {{ $article->overview['title'] }}
                        @endif
                    </p>
                @endif
                <h1 class="bericht__titel"><x-made-cms::emphasis :text="$article->title" /></h1>
                <p class="bericht__gegevens">
                    @if ($article->category !== null)
                        @if ($article->category['href'] !== null)<a class="nieuws__categorie" href="{{ $article->category['href'] }}">{{ $article->category['name'] }}</a>@else<span class="nieuws__categorie">{{ $article->category['name'] }}</span>@endif ·
                    @endif
                    @if ($article->date !== null)
                        <time datetime="{{ $article->date->toIso8601String() }}">{{ $article->date->locale('nl')->isoFormat('D MMMM YYYY') }}</time> ·
                    @endif
                    @if ($article->author !== null)
                        door {{ $article->author }} ·
                    @endif
                    {{ max(1, (int) ceil($article->words / 200)) }} min lezen
                </p>
                @if ($article->photo !== null)
                    <img class="bericht__foto" src="{{ $article->photo['url'] }}" @if ($article->photo['srcset'] !== null) srcset="{{ $article->photo['srcset'] }}" sizes="(min-width: 800px) 760px, 100vw" @endif alt="{{ $article->photo['alt'] }}" width="{{ $article->photo['width'] }}" height="{{ $article->photo['height'] }}">
                @endif
                @if ($article->summary !== null)
                    <p class="bericht__samenvatting">{{ $article->summary }}</p>
                @endif
                <x-made-cms::strips :page="$page" />
            </article>
        @else
            <x-made-cms::strips :page="$page" />
        @endif

        @if ($news !== null)
            @if ($planned !== [])
                <section aria-labelledby="binnenkort">
                    <h2 id="binnenkort">Binnenkort</h2>
                    <ul class="nieuws">
                        @foreach ($planned as $soon)
                            <li class="nieuws__bericht" data-binnenkort="{{ $soon->id }}">
                                @if ($soon->photo !== null)
                                    <img class="nieuws__foto" src="{{ $soon->photo['url'] }}" @if ($soon->photo['srcset'] !== null) srcset="{{ $soon->photo['srcset'] }}" sizes="(min-width: 800px) 240px, 100vw" @endif alt="{{ $soon->photo['alt'] }}" width="{{ $soon->photo['width'] }}" height="{{ $soon->photo['height'] }}" loading="lazy">
                                @endif
                                @if ($soon->category !== null)
                                    <span class="nieuws__categorie">{{ $soon->category['name'] }}</span>
                                @endif
                                <h3 class="nieuws__titel"><x-made-cms::emphasis :text="$soon->title" /></h3>
                                <p class="nieuws__binnenkort">Verschijnt op <time datetime="{{ $soon->date->toIso8601String() }}">{{ $soon->date->locale('nl')->isoFormat('D MMMM [om] HH:mm') }}</time></p>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <section aria-labelledby="berichten">
                <h2 id="berichten">Berichten</h2>
                @if ($categories !== [])
                    <nav class="nieuws__filter" aria-label="Filter op categorie">
                        <ul>
                            <li><a href="{{ $news->path() }}"{!! collect($categories)->contains('current', true) ? '' : ' aria-current="page"' !!}>Alle</a></li>
                            @foreach ($categories as $category)
                                <li><a href="{{ $category->href }}"{!! $category->current ? ' aria-current="page"' : '' !!}>{{ $category->name }}</a></li>
                            @endforeach
                        </ul>
                    </nav>
                @endif
                @if ($news->isEmpty())
                    <p>Nog geen berichten.</p>
                @else
                    <ul class="nieuws">
                        @foreach ($news as $item)
                            <li class="nieuws__bericht" data-bericht="{{ $item->id }}">
                                @if ($item->photo !== null)
                                    <img class="nieuws__foto" src="{{ $item->photo['url'] }}" @if ($item->photo['srcset'] !== null) srcset="{{ $item->photo['srcset'] }}" sizes="(min-width: 800px) 240px, 100vw" @endif alt="{{ $item->photo['alt'] }}" width="{{ $item->photo['width'] }}" height="{{ $item->photo['height'] }}" loading="lazy">
                                @endif
                                @if ($item->featured)
                                    <span class="nieuws__uitgelicht">Uitgelicht</span>
                                @endif
                                @if ($item->category !== null && $item->category['href'] !== null)
                                    <a class="nieuws__categorie" href="{{ $item->category['href'] }}">{{ $item->category['name'] }}</a>
                                @endif
                                @if ($item->date !== null)
                                    <time class="nieuws__datum" datetime="{{ $item->date->toIso8601String() }}">{{ $item->date->locale('nl')->isoFormat('D MMMM YYYY') }}</time>
                                @endif
                                <h3 class="nieuws__titel"><a href="{{ $item->href }}"><x-made-cms::emphasis :text="$item->title" /></a></h3>
                                @if ($item->summary !== null)
                                    <p>{{ $item->summary }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if ($news->hasPages())
                    <nav class="nieuws__paginas" aria-label="Meer berichten">
                        @if ($news->previousPageUrl() !== null)
                            <a href="{{ $news->previousPageUrl() }}" rel="prev">Nieuwere berichten</a>
                        @endif
                        <span>Pagina {{ $news->currentPage() }} van {{ $news->lastPage() }}</span>
                        @if ($news->nextPageUrl() !== null)
                            <a href="{{ $news->nextPageUrl() }}" rel="next">Oudere berichten</a>
                        @endif
                    </nav>
                @endif
            </section>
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
