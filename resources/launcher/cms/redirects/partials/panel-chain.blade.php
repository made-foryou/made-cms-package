{{--
    A chain beside the list (design 17.8): the hops now and the one after "Herstellen", which points only this redirect
    at the end.
--}}
<section class="kaart metapaneel redirectpaneel" id="{{ $anchor }}" tabindex="-1" aria-labelledby="made-cms-redirect-kop">
    <div class="metapaneel-titel">
        <span class="eyebrow">{{ $t('redirects.screen.chain.eyebrow') }}</span>
        <h2 id="made-cms-redirect-kop">{{ $panel['heading'] }}</h2>
        <p class="kaart-tekst">{{ $panel['text'] }}</p>
    </div>
    @include('made-cms-package-launcher::cms.redirects.partials.done')
    @error('to')
        <div class="melding alarm" role="alert">
            <span class="bol alarm" aria-hidden="true"></span>
            <span class="melding-tekst">{{ $message }}</span>
        </div>
    @enderror
    <div class="redirectketting">
        <span class="eyebrow">{{ $t('redirects.screen.chain.now') }}</span>
        @foreach ($panel['now'] as $hop)
            <div class="ketting"><span class="ketting-pad">{{ $hop['from'] }}</span><span aria-hidden="true">→</span><span class="sr-only">{{ $t('redirects.screen.redirects.arrow') }}</span><span class="ketting-pad">{{ $hop['to'] }}</span><span class="klein">{{ $hop['label'] }}</span></div>
        @endforeach
    </div>
    <div class="redirectketting">
        <span class="eyebrow">{{ $t('redirects.screen.chain.after') }}</span>
        <div class="ketting goed"><span class="ketting-pad">{{ $panel['after']['from'] }}</span><span aria-hidden="true">→</span><span class="sr-only">{{ $t('redirects.screen.redirects.arrow') }}</span><span class="ketting-pad">{{ $panel['after']['to'] }}</span><span class="klein">{{ $panel['after']['label'] }}</span></div>
        <p class="klein">{{ $t('redirects.screen.chain.only_first') }}</p>
    </div>
    <form method="post" action="{{ $panel['flattenUrl'] }}" class="metapaneel-voet">
        @csrf
        <input type="hidden" name="filter" value="{{ $panel['filter'] }}">
        <div class="knoppen">
            <button type="submit" class="knop">{{ $t('redirects.screen.chain.flatten') }}</button>
            <a class="tekstlink" href="{{ $panel['leaveUrl'] }}">{{ $t('redirects.screen.chain.leave') }}</a>
            <a class="tekstlink" href="{{ $panel['editUrl'] }}">{{ $t('redirects.screen.chain.edit') }}</a>
        </div>
        <p class="metapaneel-noot">{{ $t('redirects.screen.chain.note') }}</p>
    </form>
</section>
