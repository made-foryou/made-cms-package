{{--
    The pages of the site in the order of the menu (design 9.4), each with how many links it has. A page opens through
    its address, one at a time and without a script, and lands on its own row.
--}}
<section class="linkpaginas" aria-labelledby="made-cms-links-lijst">
    <div class="metalijst-kop">
        <h2 class="linklijst-kop" id="made-cms-links-lijst">{{ $sorted }}</h2>
        <span class="metalijst-kolommen" aria-hidden="true">{{ $t('links.screen.pages.columns') }}</span>
    </div>
    <ul class="metarijen" role="list">
        @foreach ($pages as $row)
            <li @class(['linkpagina', 'open' => $row['open']]) id="{{ $row['anchor'] }}" tabindex="-1">
                <a class="linkpagina-kop" href="{{ $row['url'] }}" aria-expanded="{{ $row['open'] ? 'true' : 'false' }}">
                    <span class="metarij-tekst">
                        <span class="metarij-naam">{{ $row['title'] }}</span>
                        <span class="metarij-pad">{{ $row['path'] }}</span>
                    </span>
                    <span class="linkpagina-tellers">
                        <span><strong>{{ $row['site'] }}</strong> {{ $t('links.screen.pages.site') }}</span>
                        <span><strong>{{ $row['elsewhere'] }}</strong> {{ $t('links.screen.pages.elsewhere') }}</span>
                        <span @class(['alarm' => $row['broken'] > 0])><strong>{{ $row['broken'] }}</strong> {{ $t('links.screen.pages.broken') }}</span>
                    </span>
                    <svg class="linkpagina-pijl" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M9 6l6 6-6 6"/></svg>
                </a>
                @if ($row['open'])
                    @if ($row['links'] === [])
                        <p class="linkpagina-leeg">{{ $t('links.screen.pages.none') }}</p>
                    @else
                        <ul class="linkpagina-links" role="list">
                            @foreach ($row['links'] as $link)
                                <li class="paginalink">
                                    <span class="linkmerk klein {{ $link['tone'] }}" aria-hidden="true"></span>
                                    <span class="metarij-tekst">
                                        <span class="paginalink-tekst">{{ $link['text'] }}</span>
                                        <a class="paginalink-doel" href="{{ $link['targetUrl'] }}">{{ $link['target'] }}</a>
                                        @if ($link['standing'] !== null)
                                            <span class="paginalink-stand {{ $link['tone'] }}">{{ ucfirst($link['standing']) }}</span>
                                        @endif
                                        @foreach ($link['notes'] as $note)
                                            <span class="klein">{{ $note }}</span>
                                        @endforeach
                                        @if ($link['vague'] !== null)
                                            <span class="linkvaag">{{ $link['vague'] }}</span>
                                        @endif
                                    </span>
                                    <span class="paginalink-soort">
                                        <span class="pil">{{ $link['scope'] }}</span>
                                        @include('made-cms-package-launcher::cms.links.partials.chips', ['chips' => $link['chips']])
                                    </span>
                                    @if ($link['replaceUrl'] !== null)
                                        <a class="actie klein" href="{{ $link['replaceUrl'] }}" aria-label="{{ $link['replaceLabel'] }}">{{ $t('links.screen.pages.replace') }}</a>
                                    @elseif ($link['editUrl'] !== null)
                                        <a class="actie klein" href="{{ $link['editUrl'] }}" aria-label="{{ $link['editLabel'] }}">{{ $t('links.screen.pages.edit') }}</a>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                @endif
            </li>
        @endforeach
    </ul>
    @include('made-cms-package-launcher::cms.links.partials.more')
</section>
