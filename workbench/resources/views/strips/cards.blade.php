{{--
    The cards strip of the workbench: rich values come ready to render, a link is {href, target, rel} or null (and
    <x-made-cms::link> prints nothing for null), an icon the image as the site renders it or null.
    Every card is one direct child of data-cms-items; the fields in it name the field of the item.
    A heading renders nothing without a text, and its look hangs on a class, as the editor may change its level.
--}}
<section data-cms-strip="{{ $strip->id }}" id="{{ $strip->anchor }}" data-kolommen="{{ $strip->kolommen }}">
    <x-made-cms::heading :heading="$strip->kop" field="kop" class="kaarten__kop" />

    <ul data-cms-items="kaarten">
        @foreach ($strip->kaarten as $kaart)
            <li>
                @if ($kaart['icoon'])
                    <img src="{{ $kaart['icoon']['url'] }}" alt="{{ $kaart['icoon']['alt'] }}" style="width: 48px; height: 48px; object-fit: cover" data-cms-field="icoon">
                @endif

                <x-made-cms::heading :heading="$kaart['titel']" field="titel" emphasis class="kaart__titel" />

                @if ($kaart['tekst'])
                    <p data-cms-field="tekst">{!! nl2br(e($kaart['tekst'])) !!}</p>
                @endif

                <x-made-cms::link :link="$kaart['link']" field="link">Lees meer</x-made-cms::link>
            </li>
        @endforeach
    </ul>
</section>
