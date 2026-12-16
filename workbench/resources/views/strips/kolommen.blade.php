{{--
    Text in one, two or three columns. A column the choice hides comes as null, a button that goes to a page has no
    document and one that downloads a document no link: the view prints what it gets.
--}}
<section data-cms-strip="{{ $strip->id }}" id="{{ $strip->anchor }}" data-aantal="{{ $strip->aantal }}" class="kolommen">
    <x-made-cms::heading :heading="$strip->kop" field="kop" />

    <div style="display: grid; grid-template-columns: repeat({{ (int) $strip->aantal }}, 1fr); gap: 24px">
        @foreach (['kolom_1', 'kolom_2', 'kolom_3'] as $kolom)
            @if ($strip->{$kolom} !== null)
                <div data-cms-field="{{ $kolom }}">{!! $strip->{$kolom} !!}</div>
            @endif
        @endforeach
    </div>

    <ul data-cms-items="knoppen">
        @foreach ($strip->knoppen as $knop)
            <li>
                @if ($knop['bestand'])
                    <a href="{{ $knop['bestand']['url'] }}" data-cms-field="bestand">{{ $knop['tekst'] }}</a>
                @else
                    <x-made-cms::link :link="$knop['link']" field="link">{{ $knop['tekst'] }}</x-made-cms::link>
                @endif
            </li>
        @endforeach
    </ul>
</section>
