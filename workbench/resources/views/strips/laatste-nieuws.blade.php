{{--
    The newest articles, as many as the strip asks for, each with its photo, date, title and a link (Http\Site\Article,
    from with()). The list is no field: an editor changes the articles on the screen of the news, not here.
--}}
<section data-cms-strip="{{ $strip->id }}" id="{{ $strip->anchor }}" class="laatste-nieuws">
    <x-made-cms::heading :heading="$strip->kop" field="kop" />

    @if ($strip->berichten === [])
        <p>Nog geen berichten.</p>
    @else
        <ul class="nieuws">
            @foreach ($strip->berichten as $bericht)
                <li class="nieuws__bericht" data-bericht="{{ $bericht->id }}">
                    @if ($bericht->photo !== null)
                        <img class="nieuws__foto" src="{{ $bericht->photo['url'] }}" @if ($bericht->photo['srcset'] !== null) srcset="{{ $bericht->photo['srcset'] }}" sizes="(min-width: 800px) 240px, 100vw" @endif alt="{{ $bericht->photo['alt'] }}" width="{{ $bericht->photo['width'] }}" height="{{ $bericht->photo['height'] }}" loading="lazy">
                    @endif
                    @if ($bericht->date !== null)
                        <time class="nieuws__datum" datetime="{{ $bericht->date->toIso8601String() }}">{{ $bericht->date->locale('nl')->isoFormat('D MMMM YYYY') }}</time>
                    @endif
                    <h3 class="nieuws__titel"><a href="{{ $bericht->href }}"><x-made-cms::emphasis :text="$bericht->title" /></a></h3>
                </li>
            @endforeach
        </ul>
    @endif
</section>
