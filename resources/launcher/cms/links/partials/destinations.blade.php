{{--
    The destinations of the site (design 9.3), the one on most pages first: how it stands as a slanted mark and in
    words, and how it opens as small labels. A row opens its panel.
--}}
<section class="metalijst linklijst" aria-labelledby="made-cms-links-lijst">
    <div class="metalijst-kop">
        <h2 class="linklijst-kop" id="made-cms-links-lijst">{{ $sorted }}</h2>
        <span class="metalijst-kolommen" aria-hidden="true">{{ $t('links.screen.columns') }}</span>
    </div>
    <ul class="metarijen" role="list">
        @foreach ($links as $row)
            <li>
                <a @class(['metarij', 'bestemmingrij', 'open' => $row['open']]) href="{{ $row['url'] }}"@if ($row['open']) aria-current="true"@endif>
                    <span class="linkmerk {{ $row['tone'] }}" aria-hidden="true"></span>
                    <span class="metarij-tekst">
                        <span class="metarij-naam">{{ $row['title'] }}</span>
                        <span class="metarij-pad">{{ $row['meta'] }}</span>
                    </span>
                    @include('made-cms-package-launcher::cms.links.partials.chips', ['chips' => $row['chips']])
                </a>
            </li>
        @endforeach
    </ul>
    @include('made-cms-package-launcher::cms.links.partials.more')
    @if ($internal !== null)
        <div class="linkintern">
            <span>{{ $internal['text'] }}</span>
            <a class="tekstlink klein" href="{{ $internal['url'] }}">{{ $t('links.screen.internal.show') }}</a>
        </div>
    @endif
</section>
