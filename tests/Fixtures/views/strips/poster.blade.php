{{--
    The poster strip of the fixtures: headings with a style apart from their level, which the heading component prints
    as data-heading-style, also on the title of every card.
--}}
<section data-cms-strip="{{ $strip->id }}">
    <x-made-cms::heading :heading="$strip->kop" field="kop" />

    <ul data-cms-items="kaarten">
        @foreach ($strip->kaarten as $kaart)
            <li>
                <x-made-cms::heading :heading="$kaart['titel']" field="titel" />
            </li>
        @endforeach
    </ul>
</section>
