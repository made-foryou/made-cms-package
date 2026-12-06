@extends('made-cms-package-launcher::cms.layout', ['title' => $screen->label()])

@section('content')
    <section class="welkom kop-met-actie">
        <div class="kop-tekst">
            <span class="eyebrow">{{ $screen->group()->label() }}</span>
            <h1 id="made-cms-titel">{{ $screen->label() }}</h1>
            <p class="intro">{{ $t('pages.index.intro') }}</p>
        </div>
        <a class="knop" href="{{ $createUrl }}">{{ $t('pages.index.new') }}</a>
    </section>

    @if ($cards !== [])
        <section class="stand" aria-label="{{ $t('pages.index.state.label') }}" data-swap="cards">
            @foreach ($cards as $card)
                <div @class(['standkaart', $card['tone'] => $card['tone'] !== null])>
                    <span class="standkaart-getal">{{ $card['count'] }}</span>
                    <span class="standkaart-tekst">{{ $card['text'] }}</span>
                    <span class="standkaart-sub">{{ $card['sub'] }}</span>
                </div>
            @endforeach
        </section>
    @endif

    <section class="blok" aria-labelledby="made-cms-alle" data-pages data-config="{{ json_encode($tree, JSON_THROW_ON_ERROR) }}">
        <div class="sectiekop">
            <h2 id="made-cms-alle">{{ $t('pages.index.heading') }}</h2>
            <span class="sectiekop-rechts">
                <span class="sectienoot">{{ $t('pages.index.order') }}</span>
                @if ($tagOptions !== [])
                    <a class="tekstlink klein" href="{{ $tagsUrl }}">{{ $t('pages.tags.manage') }} <span aria-hidden="true">→</span></a>
                @endif
            </span>
        </div>
        @if ($cards === [])
            <p class="leeg">{{ $t('pages.index.empty') }}</p>
        @else
            {{-- Plain forms that work without a script; pages.js searches and filters in place. --}}
            <div class="paginazoek">
                <form class="zoek paginazoek-veld" role="search" method="get" action="{{ $indexUrl }}" data-pages-search>
                    <label class="sr-only" for="made-cms-pagina-zoek">{{ $t('pages.index.search') }}</label>
                    <span class="zoek-icoon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg></span>
                    <input class="zoekveld" id="made-cms-pagina-zoek" type="search" name="q" value="{{ $search }}" autocomplete="off" placeholder="{{ $t('pages.index.search_placeholder') }}">
                    @if ($filter !== 'all')
                        <input type="hidden" name="filter" value="{{ $filter }}">
                    @endif
                </form>
                <form class="paginafilters" method="get" action="{{ $indexUrl }}" role="group" aria-label="{{ $t('pages.index.filters_label') }}" data-swap="filters">
                    @if ($search !== '')
                        <input type="hidden" name="q" value="{{ $search }}">
                    @endif
                    @foreach ($filters as $item)
                        <button type="submit" class="filter" name="filter" value="{{ $item['value'] }}" aria-pressed="{{ $item['pressed'] ? 'true' : 'false' }}" data-filter="{{ $item['value'] }}">@if ($item['dot'])<span class="filter-bol" aria-hidden="true"></span>@endif{{ $item['label'] }} <span>{{ $item['count'] }}</span></button>
                    @endforeach
                </form>
            </div>

            {{-- What a move that did not work says, until the editor closes it or moves another page. --}}
            <div class="boom-meldplek" role="status" data-slot="tree-notice"></div>
            <template data-tree-notice>
                <div class="melding alarm">
                    <span class="bol alarm" aria-hidden="true"></span>
                    <span class="melding-tekst" data-slot="tree-notice-text"></span>
                    <button type="button" class="mediabrowser-kruis" aria-label="{{ $t('pages.tree.close_notice') }}" title="{{ $t('pages.tree.close_notice') }}" data-slot="tree-notice-close">×</button>
                </div>
            </template>
            <p class="sr-only" aria-live="polite" data-slot="tree-announce"></p>
            {{-- Where a dragged page lands: a line at the depth it gets, with the page it goes under. --}}
            <template data-tree-place>
                <li class="boom-plek" aria-hidden="true"><span class="boom-plek-label"></span></li>
            </template>

            {{-- pages.js reads this screen again after every move, search and filter, and takes this part from it. --}}
            <div class="paginalijst" data-swap="list">
                <p class="sr-only" data-slot="pages-found">{{ $found }}</p>
                {{-- Every tag once, with its count of pages: pages.js fills the window of a row with them. --}}
                <template data-tag-options>
                    @foreach ($tagOptions as $tag)
                        @include('made-cms-package-launcher::cms.pages.partials.tag-option')
                    @endforeach
                </template>
                @if ($taggedNotice !== null)
                    <div class="melding" role="status">
                        <span class="bol goed" aria-hidden="true"></span>
                        <span class="melding-tekst">{{ $taggedNotice }}</span>
                    </div>
                @endif
                @if ($foundList !== null && $foundList['rows'] === [])
                    {{-- Design 5.6: one text for every search that finds nothing. --}}
                    <div class="leeg vondst-leeg">
                        <strong>{{ $t('pages.filters.none') }}</strong>
                        <span>{{ $t('pages.filters.none_hint') }}</span>
                        <a href="{{ $indexUrl }}">{{ $t('pages.filters.clear') }}</a>
                    </div>
                @elseif ($foundList !== null)
                    {{-- Design 5.4: what a search finds over the whole site, flat, with whole addresses; it moves nothing. --}}
                    <section class="menublok vondst" id="{{ $foundList['id'] }}" aria-labelledby="{{ $foundList['id'] }}-naam">
                        <div class="menublok-kop">
                            <span class="menublok-naam" id="{{ $foundList['id'] }}-naam">{{ $foundList['name'] }}</span>
                            <span class="menublok-aantal">{{ $foundList['count'] }}<span class="sr-only"> {{ $foundList['pages'] }}</span></span>
                        </div>
                        <div class="menublok-balk">
                            <p class="menublok-hint">{{ $foundList['hint'] }}</p>
                        </div>
                        <ul class="boom" data-list="{{ $foundList['key'] }}">
                            @foreach ($foundList['rows'] as $row)
                                @include('made-cms-package-launcher::cms.pages.partials.row')
                            @endforeach
                        </ul>
                    </section>
                @else
                    {{-- A block per menu (design 5.1). It opens and closes without a script; pages.js remembers it. --}}
                    @foreach ($blocks as $block)
                        @php
                            $addErrors = $block['add'] === null ? null : $errors->getBag($block['add']['errors']);
                            $addError = $addErrors?->has('page_id') ? $addErrors->first('page_id') : null;
                        @endphp
                        <section class="menublok" id="{{ $block['id'] }}" aria-labelledby="{{ $block['id'] }}-naam" data-block="{{ $block['key'] }}">
                            <details class="menublok-klap" open data-block-toggle>
                                <summary class="menublok-kop">
                                    <svg class="menublok-pijl" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M9 6l6 6-6 6"/></svg>
                                    <span class="menublok-naam" id="{{ $block['id'] }}-naam">{{ $block['name'] }}</span>
                                    <span class="menublok-aantal">{{ $block['count'] }}<span class="sr-only"> {{ $block['pages'] }}</span></span>
                                </summary>
                                <div class="menublok-balk">
                                    <p class="menublok-hint">{{ $block['hint'] }}</p>
                                    @if ($block['key'] === 'main' && $collapsible)
                                        {{-- pages.js shows it and says what it does next: collapse while a page stands open, else expand. --}}
                                        <button type="button" class="tekstlink klein" data-tree-all data-label-expand="{{ $expandAll }}" data-label-collapse="{{ $collapseAll }}" hidden>{{ $collapsed ? $expandAll : $collapseAll }}</button>
                                    @endif
                                    @if ($block['add'] !== null)
                                        <details class="menublok-toevoegen"@if ($addError !== null) open @endif>
                                            <summary class="tekstlink klein">{{ $t('pages.menus.add') }}</summary>
                                            <div class="menublok-paneel">
                                                @if ($block['add']['none'] !== null)
                                                    <p class="veld-hint">{{ $block['add']['none'] }}</p>
                                                @else
                                                    <form class="menublok-formulier" method="post" action="{{ $block['add']['url'] }}">
                                                        @csrf
                                                        <div @class(['veld', 'fout' => $addError !== null])>
                                                            <label for="{{ $block['add']['field'] }}">{{ $block['add']['label'] }}</label>
                                                            <span class="menublok-keuze">
                                                                <select id="{{ $block['add']['field'] }}" name="page_id" required @if ($addError !== null) aria-invalid="true" aria-describedby="{{ $block['add']['field'] }}-fout" @endif>
                                                                    @foreach ($block['add']['options'] as $option)
                                                                        <option value="{{ $option['id'] }}">{{ $option['label'] }}</option>
                                                                    @endforeach
                                                                </select>
                                                                <button type="submit" class="knop klein">{{ $t('pages.menus.add_submit') }}</button>
                                                            </span>
                                                            @if ($addError !== null)
                                                                <p class="veld-fout" id="{{ $block['add']['field'] }}-fout" role="alert">{{ $addError }}</p>
                                                            @endif
                                                        </div>
                                                    </form>
                                                @endif
                                            </div>
                                        </details>
                                    @endif
                                </div>
                                @if ($block['notice'] !== null)
                                    <div class="melding" role="status">
                                        <span class="bol goed" aria-hidden="true"></span>
                                        <span class="melding-tekst">{{ $block['notice'] }}</span>
                                    </div>
                                @endif
                                @if ($block['rows'] === [])
                                    <p class="leeg">{{ $block['empty'] }}</p>
                                @else
                                    @php
                                        $listAttributes = $block['levels'] > 0 ? ' data-tree data-levels="'.$block['levels'].'"' : '';
                                        $listAttributes .= $block['moved'] !== null ? ' data-moved="'.e($block['moved']).'"' : '';
                                    @endphp
                                    <ul class="boom" data-list="{{ $block['key'] }}"{!! $listAttributes !!}>
                                        @foreach ($block['rows'] as $row)
                                            @include('made-cms-package-launcher::cms.pages.partials.row')
                                        @endforeach
                                    </ul>
                                @endif
                            </details>
                        </section>
                    @endforeach
                @endif
            </div>
            <p class="paginanieuws">{{ $t('pages.index.news') }}@if ($newsUrl !== null) <a href="{{ $newsUrl }}">{{ $t('pages.index.news_link') }}</a>@endif</p>
        @endif
    </section>

    @if ($deleted !== [])
        <section class="blok" aria-labelledby="made-cms-verwijderd">
            <div class="sectiekop">
                <h2 id="made-cms-verwijderd">{{ $t('pages.index.deleted.heading') }}</h2>
                <span class="sectienoot">{{ $t('pages.index.deleted.caption', ['days' => $keepDays]) }}</span>
            </div>
            @error('restore')
                <p class="bericht fout" role="alert">{{ $message }}</p>
            @enderror
            <ul class="lijst">
                @foreach ($deleted as $page)
                    <li class="punt">
                        <span class="punt-tekst">
                            <span class="punt-titel">{{ $page['title'] }}</span>
                            <span class="punt-meta"><span class="boomrij-pad">{{ $page['path'] }}</span> · {{ $t('pages.index.deleted.on', ['date' => $page['deletedAt']]) }}</span>
                        </span>
                        @if ($page['parentDeleted'])
                            <span class="punt-meta">{{ $t('pages.index.deleted.parent_deleted') }}</span>
                        @else
                            <form method="post" action="{{ $page['restoreUrl'] }}">
                                @csrf
                                <button type="submit" class="actie klein" aria-label="{{ $t('pages.index.deleted.restore_label', ['title' => $page['title']]) }}">{{ $t('pages.index.deleted.restore') }}</button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
@endsection

@push('scripts')
    <script type="module" src="{{ $treeScript }}"@if ($nonce) nonce="{{ $nonce }}"@endif></script>
@endpush
