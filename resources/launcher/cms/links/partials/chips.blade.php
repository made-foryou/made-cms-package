{{-- How a link opens, as small labels. --}}
@if ($chips !== [])
    <span class="linkchips">
        @foreach ($chips as $chip)
            <span class="relchip">{{ $chip }}</span>
        @endforeach
    </span>
@endif
