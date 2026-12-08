{{-- The state of a screen in a row of numbers (the pages screen, the news screen): each card a number, what it counts and a line under it; a tone of nadruk or aandacht lets one stand out. pages.js swaps it with the list (data-swap). --}}
<section class="stand" aria-label="{{ $label }}" data-swap="cards">
    @foreach ($cards as $card)
        <div @class(['standkaart', $card['tone'] => $card['tone'] !== null])>
            <span class="standkaart-getal">{{ $card['count'] }}</span>
            <span class="standkaart-tekst">{{ $card['text'] }}</span>
            <span class="standkaart-sub">{{ $card['sub'] }}</span>
        </div>
    @endforeach
</section>
