{{--
    The card "Hoe hij ervoor staat" (design 15.2, without figures as in 17.16) on the screen of a page or an article, in
    the words of its screen ($words, CardWords): what the page asks for, the urgent first.
--}}
<section class="kaart" aria-labelledby="made-cms-stand">
    <div class="sectiekop">
        <h2 id="made-cms-stand">{{ $words->text('attention.heading') }}</h2>
        <span class="sectienoot">{{ $words->text('attention.caption') }}</span>
    </div>
    @if ($attention['items'] === [])
        <p class="kaart-tekst">{{ $words->text('attention.empty') }}</p>
    @else
        <ul class="aandachtspunten">
            @foreach ($attention['items'] as $item)
                <li class="aandachtspunt">
                    <span class="aandacht-stip {{ $item['severity'] }}" aria-hidden="true"></span>
                    <span class="punt-tekst">
                        <span class="aandacht-titel"><span class="sr-only">{{ $words->text('attention.severity.'.$item['severity']) }}: </span>{{ $item['title'] }}</span>
                        <span class="punt-meta">{{ $item['meta'] }}</span>
                    </span>
                    @if ($item['url'] !== null)
                        <a class="tekstlink klein" href="{{ $item['url'] }}">{{ $item['action'] }}</a>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</section>
