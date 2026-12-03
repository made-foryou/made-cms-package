{{--
    The card on Start that announces news (design 1.1): $card from ReleaseNoteCards::announcement(). "Lees wat er nieuw
    is" opens the panel (whats-new.js), the page of every version without a script; "Melding sluiten" notes the version
    as seen, a plain form that comes back to Start and that the script sends itself.
--}}
<section class="nieuwkaart" aria-labelledby="made-cms-nieuwkaart-kop" data-whats-new-news>
    <div class="nieuwkaart-tekst">
        <p class="nieuwkaart-eyebrow"><span class="nieuwkaart-streep" aria-hidden="true"></span>{{ $t('whats_new.card.eyebrow', ['number' => $card['number']]) }}</p>
        <h2 id="made-cms-nieuwkaart-kop">{{ $t('whats_new.card.title') }}</h2>
        <p class="nieuwkaart-aankondiging">{{ $card['text'] }}</p>
    </div>
    <div class="nieuwkaart-acties">
        <a class="knop stil" href="{{ $whatsNew['url'] }}" data-whats-new-open>{{ $t('whats_new.card.read') }}</a>
        <form method="POST" action="{{ $card['dismiss'] }}" data-whats-new-dismiss>
            @csrf
            <button type="submit" class="nieuw-sluit" aria-label="{{ $t('whats_new.card.dismiss') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
        </form>
    </div>
</section>
