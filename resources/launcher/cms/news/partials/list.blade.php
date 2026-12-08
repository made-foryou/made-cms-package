{{-- The rows of a group of the news screen, and the way to its next round: a plain link that pages.js follows in place, after which the focus goes to the first article that came in (data-focus). --}}
<ul class="boom berichtlijst" data-list="{{ $group['key'] }}">
    @foreach ($group['rows'] as $row)
        @include('made-cms-package-launcher::cms.news.partials.row')
    @endforeach
</ul>
@if ($group['more'] !== null)
    <p class="berichtlijst-meer">
        <a class="actie klein" href="{{ $group['more']['url'] }}" data-filter-link data-focus="{{ $group['more']['focus'] }}">{{ $group['more']['label'] }}</a>
        <span class="sectienoot">{{ $group['more']['shown'] }}</span>
    </p>
@endif
