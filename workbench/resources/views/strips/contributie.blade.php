{{--
    The membership fees of the workbench: a number is an int or null, an amount {cents, currency} or null, and the view
    writes an amount as it likes. The number of members prints its digits as they are, so it carries data-cms-field
    and the frame shows a new number while an editor types; an amount reloads the frame after its save.
--}}
<section data-cms-strip="{{ $strip->id }}" id="{{ $strip->anchor }}">
    <x-made-cms::heading :heading="$strip->kop" field="kop" />

    @if ($strip->leden !== null)
        <p>Al <strong data-cms-field="leden">{{ $strip->leden }}</strong> leden gingen je voor.</p>
    @endif

    @if ($strip->inschrijfgeld)
        <p>Eenmalig inschrijfgeld: € {{ number_format($strip->inschrijfgeld['cents'] / 100, 0, ',', '.') }}</p>
    @endif

    <ul data-cms-items="tarieven">
        @foreach ($strip->tarieven as $tarief)
            <li>
                <span data-cms-field="groep">{{ $tarief['groep'] }}</span>
                @if ($tarief['bedrag'])
                    € {{ number_format($tarief['bedrag']['cents'] / 100, 2, ',', '.') }} per jaar
                @endif
            </li>
        @endforeach
    </ul>
</section>
