{{-- Nothing to do (design 17.9, 17.9b): no dead doors and nothing open. --}}
<section class="kaart metapaneel redirectpaneel" id="{{ $anchor }}" tabindex="-1" aria-labelledby="made-cms-redirect-kop">
    @include('made-cms-package-launcher::cms.redirects.partials.done')
    <div class="metapaneel-titel">
        <span class="eyebrow redirectklaar"><span class="bol goed" aria-hidden="true"></span>{{ $t('redirects.screen.empty.eyebrow') }}</span>
        <h2 id="made-cms-redirect-kop">{{ $t('redirects.screen.empty.heading') }}</h2>
        <p class="kaart-tekst">{{ $panel['text'] }}</p>
    </div>
    <div class="redirectweten">
        <span class="eyebrow">{{ $t('redirects.screen.empty.good_to_know') }}</span>
        <p class="kaart-tekst">{{ $t('redirects.screen.empty.explain') }}</p>
    </div>
</section>
