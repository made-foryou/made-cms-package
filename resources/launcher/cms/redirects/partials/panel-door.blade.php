{{--
    A dead door beside the list (design 9.5): how often and from where visitors came, where it may go with the proposal
    of the CMS and other pages to choose, and for how long. "Doorsturen" makes the redirect at once; "Negeren" moves
    the address to the ignored ones.
--}}
@php($to = (string) old('to', $panel['to']))
@php($type = (string) old('type', 'permanent'))
<section class="kaart metapaneel redirectpaneel" id="{{ $anchor }}" tabindex="-1" aria-labelledby="made-cms-redirect-kop">
    <div class="metapaneel-titel">
        <span class="eyebrow">{{ $t('redirects.screen.door.eyebrow') }}</span>
        <h2 id="made-cms-redirect-kop" class="redirectpaneel-pad">{{ $panel['path'] }}</h2>
        <p class="kaart-tekst">{{ $panel['summary'] }}</p>
    </div>
    @include('made-cms-package-launcher::cms.redirects.partials.done')
    <form class="formulier" method="post" action="{{ $panel['forwardUrl'] }}">
        @csrf
        <input type="hidden" name="filter" value="{{ $panel['filter'] }}">
        <div class="velden">
            <div @class(['veld', 'fout' => $errors->has('to')])>
                <label for="made-cms-redirect-naar">{{ $t('redirects.screen.door.to') }}</label>
                <input id="made-cms-redirect-naar" type="text" name="to" value="{{ $to }}" placeholder="{{ $t('redirects.screen.door.to_placeholder') }}" autocomplete="off" spellcheck="false" aria-describedby="made-cms-redirect-naar-hint{{ $errors->has('to') ? ' made-cms-redirect-naar-fout' : '' }}"@error('to') aria-invalid="true"@enderror>
                <p class="veld-hint" id="made-cms-redirect-naar-hint">{{ $panel['toHint'] }}</p>
                @error('to')
                    <p class="veld-fout" id="made-cms-redirect-naar-fout">{{ $message }}</p>
                @enderror
            </div>
            @if ($panel['chips'] !== [])
                <div class="redirectkeuzes" data-fill-group hidden>
                    <span class="redirectkeuzes-label">{{ $t('redirects.screen.door.choose') }}</span>
                    @foreach ($panel['chips'] as $chip)
                        <button type="button" class="filter" data-fill="made-cms-redirect-naar" data-value="{{ $chip['value'] }}" aria-pressed="{{ $chip['value'] === $to ? 'true' : 'false' }}">{{ $chip['label'] }}</button>
                    @endforeach
                </div>
            @endif
            <fieldset class="redirecttype">
                <legend>{{ $t('redirects.screen.door.type') }}</legend>
                <div class="keuzes">
                    <label class="keuzekaart">
                        <input type="radio" name="type" value="permanent" @checked($type === 'permanent')>
                        <span class="keuzekaart-tekst">
                            <span class="keuzekaart-naam">{{ $t('redirects.screen.door.permanent') }}</span>
                            <span class="klein">{{ $t('redirects.screen.door.permanent_text') }}</span>
                        </span>
                    </label>
                    <label class="keuzekaart">
                        <input type="radio" name="type" value="temporary" @checked($type === 'temporary')>
                        <span class="keuzekaart-tekst">
                            <span class="keuzekaart-naam">{{ $t('redirects.screen.door.temporary') }}</span>
                            <span class="klein">{{ $t('redirects.screen.door.temporary_text') }}</span>
                        </span>
                    </label>
                </div>
            </fieldset>
        </div>
        <div class="metapaneel-voet">
            <div class="knoppen">
                <button type="submit" class="knop">{{ $t('redirects.screen.door.forward') }}</button>
                <button type="submit" class="knop stil" form="made-cms-redirect-negeren">{{ $t('redirects.screen.door.ignore') }}</button>
            </div>
            <p class="metapaneel-noot">{{ $panel['note'] }}</p>
        </div>
    </form>
    <form id="made-cms-redirect-negeren" method="post" action="{{ $panel['ignoreUrl'] }}" hidden>
        @csrf
        <input type="hidden" name="filter" value="{{ $panel['filter'] }}">
    </form>
</section>
