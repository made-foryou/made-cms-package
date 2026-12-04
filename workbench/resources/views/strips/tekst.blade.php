{{--
    A heading with running text that takes tables. The site styles a table itself; the layout keeps a wide one inside
    the screen of a phone (see the README).
--}}
<section data-cms-strip="{{ $strip->id }}" class="tekst">
    <x-made-cms::heading :heading="$strip->kop" field="kop" />

    <div data-cms-field="tekst">{!! $strip->tekst !!}</div>
</section>
