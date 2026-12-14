@extends('made-cms-package-launcher::cms.layout', ['title' => $screenName])

@php
    $external = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M7 17L17 7"/><path d="M9 7h8v8"/></svg>';
@endphp

@section('content')
    <section class="welkom kop-met-actie">
        <div class="kop-tekst">
            <span class="eyebrow">{{ $screen->group()->label() }}</span>
            <h1 id="made-cms-titel">{{ $screenName }}</h1>
            <p class="intro">{{ $intro }}</p>
        </div>
        @if ($siteUrl !== null || $createUrl !== null)
            <div class="kop-regel">
                @if ($siteUrl !== null)
                    <a class="tekstlink met-icoon" href="{{ $siteUrl }}" target="_blank" rel="noopener" aria-label="{{ $t('news.index.on_site_label', ['path' => $sitePath, 'screen' => $screenName]) }}">{{ $t('news.index.on_site', ['screen' => $screenName]) }}{!! $external !!}</a>
                @endif
                @if ($createUrl !== null)
                    <a class="knop" href="{{ $createUrl }}">{{ $t('news.index.new') }}</a>
                @endif
            </div>
        @endif
    </section>

    @if ($setup !== null)
        {{-- The articles live under the page that lists them (vraag 4): make that page, or give one its type. Articles
             that lost their page still show below. --}}
        <section class="blok" aria-labelledby="made-cms-eerst">
            <div class="sectiekop">
                <h2 id="made-cms-eerst">{{ $t('news.setup.heading') }}</h2>
            </div>
            <p class="leeg">{{ $setup['text'] }}</p>
            <p class="knoppen">
                <a class="knop" href="{{ $setup['createUrl'] }}">{{ $t('news.setup.create') }}</a>
                <a class="tekstlink" href="{{ $setup['pagesUrl'] }}">{{ $t('news.setup.pages') }}</a>
            </p>
        </section>
    @endif

    @if ($setup === null || $cards !== [])
        @if ($cards !== [])
            @include('made-cms-package-launcher::cms.partials.state-cards', ['label' => $t('news.index.state.label')])
        @endif

        {{-- pages.js shows the articles of every tick and every round in place, as it does on the pages screen. --}}
        <section class="blok" aria-labelledby="made-cms-alle" data-pages data-config="{}">
            <div class="sectiekop">
                <h2 id="made-cms-alle">{{ $t('news.index.heading') }}</h2>
                @if ($categoriesLink !== null)
                    <span class="sectiekop-rechts">
                        <a class="tekstlink klein" href="{{ $categoriesLink['url'] }}">{{ $categoriesLink['label'] }} <span aria-hidden="true">→</span></a>
                    </span>
                @endif
            </div>
            @if ($cards === [])
                <p class="leeg">{{ $t('news.index.empty') }}</p>
            @else
                {{-- One plain form that works without a script; the search field stands outside every part pages.js swaps. --}}
                <form class="paginazoek" method="get" action="{{ $indexUrl }}" role="search" data-pages-filters>
                    <div class="zoek paginazoek-veld">
                        <label class="sr-only" for="made-cms-bericht-zoek">{{ $t('news.index.search') }}</label>
                        <span class="zoek-icoon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg></span>
                        <input class="zoekveld" id="made-cms-bericht-zoek" type="search" name="q" value="{{ $search }}" autocomplete="off" placeholder="{{ $searchPlaceholder }}">
                    </div>
                    <noscript><button type="submit" class="knop klein">{{ $t('pages.filters.show') }}</button></noscript>
                    <div class="paginafilters" role="group" aria-label="{{ $t('pages.filters.label') }}" data-swap="filters">
                        @foreach ($filterBar['lists'] as $list)
                            @include('made-cms-package-launcher::cms.partials.filter-popover')
                        @endforeach
                        @foreach ($filterBar['switches'] as $switch)
                            <label class="filter filterschakel"><input type="checkbox" name="{{ $switch['key'] }}" value="1"{!! $switch['on'] ? ' checked' : '' !!}>@if ($switch['dot'])<span class="filter-bol" aria-hidden="true"></span>@endif{{ $switch['label'] }} <span class="filter-aantal">{{ $switch['count'] }}</span></label>
                        @endforeach
                    </div>
                </form>

                <p class="sr-only" aria-live="polite" data-slot="tree-announce"></p>

                {{-- pages.js reads this screen again after every search, filter and round, and takes this part from it. --}}
                <div class="paginalijst" data-swap="list" data-address="{{ $address }}">
                    @if ($filterBar['filtered'])
                        <div class="filterstand">
                            <p class="filterstand-aantal" data-slot="pages-found">{{ $filterBar['found'] }}</p>
                            <ul class="filterchips" aria-label="{{ $t('pages.filters.chips') }}">
                                @foreach ($filterBar['chips'] as $chip)
                                    <li><a class="filterchip" href="{{ $chip['url'] }}" aria-label="{{ $chip['label'] }}" data-filter-link>{{ $chip['name'] }}<span aria-hidden="true">×</span></a></li>
                                @endforeach
                            </ul>
                            <a class="tekstlink klein" href="{{ $filterBar['clear'] }}" data-filter-link>{{ $t('pages.filters.clear') }}</a>
                        </div>
                    @else
                        <p class="sr-only" data-slot="pages-found">{{ $filterBar['found'] }}</p>
                    @endif

                    {{-- What the star of a row did, once, under the filters and above the groups (design 1.1), with the way to
                         undo it; a refused star comes back to the same place. --}}
                    @if ($errors->has('featured'))
                        <p class="bericht fout" role="alert" id="made-cms-melding">{{ $errors->first('featured') }}</p>
                    @elseif ($featuredNotice !== null)
                        <div class="bericht" role="status" id="made-cms-melding">
                            <p><strong>{{ $featuredNotice['heading'] }}</strong> {{ $featuredNotice['text'] }}</p>
                            <form method="post" action="{{ $featuredNotice['url'] }}">
                                @csrf
                                <input type="hidden" name="featured" value="{{ $featuredNotice['value'] }}">
                                <input type="hidden" name="undo" value="1">
                                @foreach ($carried as $field)
                                    <input type="hidden" name="{{ $field['name'] }}" value="{{ $field['value'] }}">
                                @endforeach
                                <button type="submit" class="actie klein">{{ $t('news.featured.undo') }}</button>
                            </form>
                        </div>
                    @endif

                    @if ($foundList !== null && $foundList['rows'] === [])
                        <div class="leeg vondst-leeg">
                            <strong>{{ $t('news.filters.none') }}</strong>
                            <span>{{ $t('news.filters.none_hint') }}</span>
                            <a class="tekstlink" href="{{ $filterBar['clear'] }}" data-filter-link>{{ $t('pages.filters.clear') }}</a>
                        </div>
                    @elseif ($foundList !== null)
                        <section class="menublok vondst" id="{{ $foundList['id'] }}" aria-labelledby="{{ $foundList['id'] }}-naam">
                            <div class="menublok-kop">
                                <span class="menublok-naam" id="{{ $foundList['id'] }}-naam">{{ $foundList['name'] }}</span>
                                <span class="menublok-aantal">{{ $foundList['count'] }}<span class="sr-only"> {{ $foundList['noun'] }}</span></span>
                            </div>
                            <div class="menublok-balk">
                                <p class="menublok-hint">{{ $foundList['hint'] }}</p>
                            </div>
                            @include('made-cms-package-launcher::cms.news.partials.list', ['group' => $foundList])
                        </section>
                    @else
                        {{-- The groups (design 1.1), Uitgelicht only while an article on the site is featured. Each opens and
                             closes without a script; pages.js remembers it. --}}
                        @foreach ($groups as $group)
                            <section class="menublok" id="{{ $group['id'] }}" aria-labelledby="{{ $group['id'] }}-naam" data-block="{{ $group['key'] }}">
                                <details class="menublok-klap" open data-block-toggle>
                                    <summary class="menublok-kop">
                                        <svg class="menublok-pijl" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M9 6l6 6-6 6"/></svg>
                                        <span class="menublok-naam" id="{{ $group['id'] }}-naam">{{ $group['name'] }}</span>
                                        <span class="menublok-aantal">{{ $group['count'] }}<span class="sr-only"> {{ $group['noun'] }}</span></span>
                                    </summary>
                                    <div class="menublok-balk">
                                        <p class="menublok-hint">@if ($group['warning'])<span class="boomrij-stip" aria-hidden="true"></span>@endif{{ $group['hint'] }}</p>
                                    </div>
                                    @if ($group['rows'] === [])
                                        <p class="leeg">{{ $group['empty'] }}</p>
                                    @else
                                        @include('made-cms-package-launcher::cms.news.partials.list')
                                    @endif
                                </details>
                            </section>
                        @endforeach
                    @endif
                </div>
            @endif
        </section>
    @endif

    {{-- A refused restore comes back to this block, which shows the refusal also once it lists no article any more. --}}
    @if ($deleted !== [] || $errors->has('restore'))
        <section class="blok" aria-labelledby="made-cms-verwijderd">
            <div class="sectiekop">
                <h2 id="made-cms-verwijderd">{{ $t('news.index.deleted.heading') }}</h2>
                <span class="sectienoot">{{ $t('news.index.deleted.caption', ['days' => $keepDays]) }}</span>
            </div>
            @error('restore')
                <p class="bericht fout" role="alert">{{ $message }}</p>
            @enderror
            @if ($deleted !== [])
                <ul class="lijst">
                    @foreach ($deleted as $article)
                        <li class="punt">
                            <span class="punt-tekst">
                                <span class="punt-titel">{{ $article['title'] }}</span>
                                <span class="punt-meta"><span class="boomrij-pad">{{ $article['path'] }}</span> · {{ $t('news.index.deleted.on', ['date' => $article['deletedAt']]) }}</span>
                            </span>
                            @if ($article['restoreUrl'] === null)
                                <span class="punt-meta">{{ $t('news.index.deleted.overview_missing') }}</span>
                            @else
                                <form method="post" action="{{ $article['restoreUrl'] }}">
                                    @csrf
                                    <button type="submit" class="actie klein" aria-label="{{ $t('news.index.deleted.restore_label', ['title' => $article['title']]) }}">{{ $t('news.index.deleted.restore') }}</button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endif
@endsection

@push('scripts')
    @if ($cards !== [])
        <script type="module" src="{{ $treeScript }}"@if ($nonce) nonce="{{ $nonce }}"@endif></script>
    @endif
@endpush
