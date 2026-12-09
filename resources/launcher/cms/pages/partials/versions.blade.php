{{--
    The card "Wat er eerder gebeurde" (design 15.2) on the screen of a page or an article, in the words of its screen
    ($words, CardWords): every publication is a version, the newest is live, an older one goes back as the draft.
--}}
<section class="kaart" id="made-cms-versies" aria-labelledby="made-cms-versies-kop">
    <div class="sectiekop">
        <h2 id="made-cms-versies-kop">{{ $words->text('versions.heading') }}</h2>
        <span class="sectienoot">{{ $words->text('versions.note') }}</span>
    </div>
    @if ($versions['restored'] !== null)
        <div class="melding" role="status">
            <span class="bol goed" aria-hidden="true"></span>
            <span class="melding-tekst">{{ $versions['restored'] }} <a class="tekstlink klein" href="{{ $versions['editUrl'] }}">{{ $words->text('versions.edit') }}</a></span>
        </div>
    @endif
    @if ($versions['empty'] !== null)
        <p class="kaart-tekst">{{ $versions['empty'] }}</p>
    @else
        <ol class="versies">
            @foreach ($versions['items'] as $version)
                <li class="versie">
                    <span class="versie-stip{{ $version['live'] ? ' huidig' : '' }}" aria-hidden="true"></span>
                    <span class="punt-tekst">
                        <span class="versie-titel">{{ $version['title'] }}</span>
                        <span class="punt-meta">{{ $version['meta'] }}</span>
                    </span>
                    @if ($version['restoreUrl'] !== null)
                        @if ($versions['draft'])
                            <details class="bevestig versie-terug">
                                <summary class="knop stil" aria-label="{{ $version['label'] }}">{{ $words->text('versions.restore') }}</summary>
                                <p class="kaart-tekst">{{ $words->text('versions.confirm') }}</p>
                                <form method="post" action="{{ $version['restoreUrl'] }}">
                                    @csrf
                                    <button type="submit" class="knop">{{ $version['confirm'] }}</button>
                                </form>
                            </details>
                        @else
                            <form class="versie-terug" method="post" action="{{ $version['restoreUrl'] }}">
                                @csrf
                                <button type="submit" class="knop stil" aria-label="{{ $version['label'] }}">{{ $words->text('versions.restore') }}</button>
                            </form>
                        @endif
                    @endif
                </li>
            @endforeach
        </ol>
    @endif
</section>
