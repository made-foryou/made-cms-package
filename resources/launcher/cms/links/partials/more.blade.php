{{-- The way to the next round of rows, with how many of how many the list shows. --}}
@if ($more !== null)
    <p class="berichtlijst-meer">
        <a class="actie klein" href="{{ $more['url'] }}">{{ $t('links.screen.more') }}</a>
        <span class="sectienoot">{{ $more['shown'] }}</span>
    </p>
@endif
