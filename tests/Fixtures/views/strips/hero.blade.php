<section data-cms-strip="{{ $strip->id }}">
    <h2 data-cms-field="kop">{{ $strip->kop }}</h2>
    @if ($strip->tekst)
        <div data-cms-field="tekst">{!! $strip->tekst !!}</div>
    @endif
    @if ($strip->actie)
        <x-made-cms::link :link="$strip->actie['link']" class="actie">{{ $strip->actie['text'] }}</x-made-cms::link>
    @endif
    @foreach ($strip->knoppen as $knop)
        <x-made-cms::link :link="$knop['gaat_naar']" class="knop">{{ $knop['tekst'] }}</x-made-cms::link>
    @endforeach
</section>
