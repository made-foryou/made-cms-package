{{--
    The redirects of the site (design 9.5, 17.15): from and to, how it stands or how much it was used, how it came
    about, its type, and "Bewerken" or "Herstellen" for a chain.
--}}
<section class="redirectsectie" aria-labelledby="made-cms-redirects">
    <div class="metalijst-kop">
        <h2 id="made-cms-redirects">{{ $t('redirects.screen.redirects.heading') }}</h2>
        <span class="metalijst-kolommen">{{ $t('redirects.screen.redirects.columns') }}</span>
    </div>
    @if ($noRedirects)
        <div class="redirectleeg">
            <strong>{{ $t('redirects.screen.redirects.empty_title') }}</strong>
            <span>{{ $t('redirects.screen.redirects.empty') }}</span>
            <a class="knop stil" href="{{ $newUrl }}">{{ $t('redirects.screen.new') }}</a>
        </div>
    @else
        <ul class="redirectrijen" role="list">
            @foreach ($redirects as $row)
                <li @class(['redirectrij', 'open' => $row['open']])>
                    <span class="metarij-tekst">
                        <span class="redirectrij-pad">{{ $row['from'] }} <span aria-hidden="true">→</span><span class="sr-only">{{ $t('redirects.screen.redirects.arrow') }}</span> {{ $row['to'] }}</span>
                        <span @class(['redirectrij-meta', $row['tone'] => $row['tone'] !== null])>{{ $row['meta'] }}</span>
                        @if ($row['origin'] !== null)
                            <span class="redirectrij-herkomst"><span class="bol" aria-hidden="true"></span>{{ $row['origin'] }}</span>
                        @endif
                    </span>
                    <span @class(['pil', $row['pillTone'] => $row['pillTone'] !== null])>{{ $row['pill'] }}</span>
                    <a class="actie" href="{{ $row['url'] }}"@if ($row['open']) aria-current="true"@endif>{{ $row['action'] }}</a>
                </li>
            @endforeach
        </ul>
        <p class="metalijst-uitleg">{{ $t('redirects.screen.redirects.legend') }}</p>
    @endif
</section>
