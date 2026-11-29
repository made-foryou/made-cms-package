{{-- An image shown small: its thumbnail, or the outline of a photo. --}}
<span class="altmini-vlak" aria-hidden="true">
    @if ($thumb !== null)
        <img src="{{ $thumb }}" alt="" loading="lazy" decoding="async">
    @else
        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" focusable="false"><rect x="3" y="5" width="18" height="14" rx="3"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-8 8"/></svg>
    @endif
</span>
