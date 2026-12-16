{{-- A place of a destination: its page, the text of the link, its strip, the version it is in and what it chose itself. --}}
<li class="linkplek">
    <span class="linkplek-tekst">
        @if ($place['url'] !== null)
            <a class="linkplek-naam" href="{{ $place['url'] }}">{{ $place['page'] }}</a>
        @else
            <span class="linkplek-naam">{{ $place['page'] }}</span>
        @endif
        <span class="klein">@if ($place['text'] !== null){{ $place['text'] }} <span aria-hidden="true">·</span> @endif{{ $place['strip'] }}</span>
        @foreach ($place['notes'] as $note)
            <span class="klein">{{ $note }}</span>
        @endforeach
        @if ($place['vague'] !== null)
            <span class="linkvaag">{{ $place['vague'] }}</span>
        @endif
    </span>
    @if ($place['url'] !== null)
        <svg class="linkplek-pijl" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M9 6l6 6-6 6"/></svg>
    @endif
</li>
