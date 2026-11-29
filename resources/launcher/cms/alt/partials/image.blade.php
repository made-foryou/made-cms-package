{{--
    The image to describe (design 9.2, 17.5): the photo itself, as the editor judges it, its name and size, the pages it
    is on with the place on each, and the text around it; for an image on no page, where it is in Media instead.
--}}
<section class="altbeeld" aria-labelledby="made-cms-alt-naam">
    <div class="altfoto">
        @if ($panel['image'] !== null)
            <img src="{{ $panel['image']['url'] }}"@if ($panel['image']['srcset'] !== null) srcset="{{ $panel['image']['srcset'] }}" sizes="(min-width: 1100px) 560px, 100vw"@endif @if ($panel['image']['width'] !== null) width="{{ $panel['image']['width'] }}" height="{{ $panel['image']['height'] }}"@endif alt="" data-slot="alt-photo">
        @else
            <svg class="altfoto-icoon" width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3" y="5" width="18" height="14" rx="3"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-8 8"/></svg>
        @endif
        <p class="altbestand"><span class="altbestand-naam" id="made-cms-alt-naam">{{ $panel['name'] }}</span>@if ($panel['image'] !== null) <span class="altbestand-meta">· {{ $panel['image']['meta'] }}</span>@endif</p>
    </div>
    @if ($panel['orphan'] !== null)
        <div class="altwees">
            <span class="altlabel">{{ $t('alt.image.places') }}</span>
            <p><strong>{{ $t('alt.image.orphan.title') }}</strong> {{ $panel['orphan']['text'] }}</p>
            <p class="altklein">{{ $t('alt.image.orphan.text') }}</p>
            @if ($panel['orphan']['media'] !== null)
                <p class="altklein"><a class="tekstlink" href="{{ $panel['orphan']['media'] }}">{{ $t('alt.image.orphan.media') }}</a> {{ $t('alt.image.orphan.media_hint') }}</p>
            @endif
        </div>
    @else
        <div class="altfeiten">
            <span class="altlabel">{{ $t('alt.image.places') }}</span>
            <ul class="altplekken" role="list">
                @foreach ($panel['places'] as $place)
                    <li><strong>{{ $place['page'] }}</strong> — {{ $place['where'] }}@if ($place['note'] !== null) <span class="altklein">· {{ $place['note'] }}</span>@endif</li>
                @endforeach
            </ul>
            @if ($panel['around'] !== null)
                <span class="altlabel">{{ $t('alt.image.around') }}</span>
                <p class="altomheen">“{{ $panel['around'] }}”</p>
            @endif
        </div>
    @endif
</section>
