{{--
    Every image has an alt text or is decorative (design 17.4): the way to Media, and the last images described to look
    over, each with its alt text and a way to change it.
--}}
<section class="kaart metaklaar altklaar" id="{{ $anchor }}" tabindex="-1" aria-labelledby="made-cms-alt-klaar">
    @include('made-cms-package-launcher::cms.meta.partials.saved')
    <div class="altklaar-inhoud">
        <div class="altklaar-tekst">
            <span class="metaklaar-merk"><span class="vink" aria-hidden="true"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M5 12l5 5L20 7"/></svg></span>{{ $t('alt.finished.badge') }}</span>
            <h2 id="made-cms-alt-klaar">{{ $t('alt.finished.heading') }}</h2>
            <p class="kaart-tekst">{{ $finished['text'] }} {{ $t('alt.finished.hint') }}</p>
        </div>
        @if ($finished['media'] !== null)
            <a class="knop stil" href="{{ $finished['media'] }}">{{ $t('alt.finished.media') }}</a>
        @endif
    </div>
</section>
@if ($finished['review'] !== null)
    <section class="althierna altnakijken" aria-labelledby="made-cms-alt-nakijken">
        <div class="althierna-kop">
            <h2 id="made-cms-alt-nakijken">{{ $t('alt.review.heading') }}</h2>
            <span class="sectienoot">{{ $finished['review']['text'] }}</span>
        </div>
        <ul class="altnakijken-lijst" role="list">
            @foreach ($finished['review']['items'] as $item)
                <li class="altnakijk">
                    @include('made-cms-package-launcher::cms.alt.partials.thumb', ['thumb' => $item['thumb']])
                    <span class="altnakijk-tekst">
                        <span class="altnakijk-alt">{{ $item['alt'] }}</span>
                        <span class="altklein">{{ $item['name'] }} · {{ $item['page'] }}</span>
                    </span>
                    <a class="tekstlink" href="{{ $item['url'] }}" aria-label="{{ $item['label'] }}">{{ $t('alt.review.edit') }}</a>
                </li>
            @endforeach
        </ul>
    </section>
@endif
