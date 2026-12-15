{{--
    The icons of the kinds of a link destination (design 11.3, 11.4): one per kind, and one for a link without a
    destination. Without $linkIcon it holds all of them, each with data-icon, and the script shows the one of the kind; an
    svg has no hidden property, so it toggles the attribute.
--}}
@php($linkIcons = isset($linkIcon) ? [$linkIcon] : ['none', 'page', 'strip', 'article', 'address', 'email', 'phone', 'file'])
@foreach ($linkIcons as $icon)
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" data-icon="{{ $icon }}"@if (! isset($linkIcon) && $icon !== 'none') hidden @endif>
        @switch($icon)
            @case('page')
                <path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5"/>
                @break
            @case('strip')
                <rect x="4" y="4" width="16" height="5" rx="1.5"/><rect class="linkicoon-accent" x="4" y="12" width="16" height="8" rx="1.5"/>
                @break
            @case('article')
                <rect x="4" y="4" width="16" height="16" rx="2"/><path d="M8 8h8"/><path d="M8 12h8"/><path d="M8 16h5"/>
                @break
            @case('address')
                <circle cx="12" cy="12" r="8.5"/><path d="M3.5 12h17"/><path d="M12 3.5c2.5 2.5 2.5 14.5 0 17"/><path d="M12 3.5c-2.5 2.5-2.5 14.5 0 17"/>
                @break
            @case('email')
                <rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="M3.5 7l8.5 6 8.5-6"/>
                @break
            @case('file')
                <path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5"/><path d="M10 13h5"/><path d="M10 17h5"/>
                @break
            @case('phone')
                <path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>
                @break
            @default
                <path d="M10 14a4 4 0 0 0 5.66 0l3-3a4 4 0 0 0-5.66-5.66l-1 1"/><path d="M14 10a4 4 0 0 0-5.66 0l-3 3a4 4 0 0 0 5.66 5.66l1-1"/>
        @endswitch
    </svg>
@endforeach
