{{--
    The alt text of the open image (design 9.2, 17.14): its place in the round, the field with its meter, a proposal from
    the file name or why there is none, the choice that it is decorative, and saving it or passing it by. A plain form
    that goes on to the next image; cms.js follows the typing with the meter and lets the choice switch the field off.
--}}
<section class="kaart metapaneel altpaneel" id="{{ $anchor }}" tabindex="-1" aria-labelledby="made-cms-alt-kop">
    <div class="metapaneel-titel">
        <span class="eyebrow">{{ $panel['place']['label'] ?? $panel['single'] }}</span>
        <h2 id="made-cms-alt-kop">{{ $t('alt.panel.heading') }}</h2>
    </div>
    @include('made-cms-package-launcher::cms.meta.partials.saved')
    <form class="formulier" method="post" action="{{ $panel['url'] }}" data-alt data-config="{{ json_encode($panel['config'], JSON_THROW_ON_ERROR) }}">
        @csrf
        @method('PUT')
        @if ($panel['filter'] !== null)
            <input type="hidden" name="filter" value="{{ $panel['filter'] }}">
        @endif
        <input type="hidden" name="done" value="{{ $panel['done'] }}">
        <div class="velden">
            <div @class(['veld', 'fout' => $errors->has('alt')])>
                <label for="made-cms-alt">{{ $t('alt.panel.alt') }}</label>
                <textarea id="made-cms-alt" name="alt" rows="3" placeholder="{{ $t('alt.panel.placeholder') }}" aria-describedby="made-cms-alt-meter{{ $errors->has('alt') ? ' made-cms-alt-fout' : '' }}"@error('alt') aria-invalid="true"@enderror data-alt-field>{{ $panel['alt'] }}</textarea>
                <div class="metameter">
                    <span class="metabalk {{ $panel['meter']['tone'] }}" data-alt-bar><svg viewBox="0 0 100 6" preserveAspectRatio="none" aria-hidden="true" focusable="false"><rect class="metabalk-spoor" width="100" height="6"/><rect class="metabalk-vulling" width="{{ $panel['meter']['fill'] }}" height="6"/></svg><span class="sr-only" id="made-cms-alt-meter" data-alt-said>{{ $panel['meter']['said'] }}</span></span>
                    <span class="{{ trim('metameter-teller veld-teller '.$panel['meter']['state']) }}" aria-hidden="true" data-alt-count>{{ $panel['meter']['count'] }}</span>
                </div>
                @error('alt')
                    <p class="veld-fout" id="made-cms-alt-fout">{{ $message }}</p>
                @enderror
                @if ($panel['suggestion'] !== null)
                    <div class="metavoorstel">
                        <span class="metavoorstel-kop">{{ $panel['suggestion']['heading'] }}</span>
                        <p class="metavoorstel-tekst" data-alt-suggestion>{{ $panel['suggestion']['text'] }}</p>
                        <div class="metavoorstel-voet">
                            <button type="button" class="knop stil" hidden data-alt-suggest>{{ $t('alt.panel.suggestion.use') }}</button>
                            <span class="metavoorstel-lengte">{{ $panel['suggestion']['length'] }}</span>
                        </div>
                    </div>
                @elseif ($panel['none'] !== null)
                    <p class="altgeenvoorstel">{{ $panel['none'] }}</p>
                @endif
            </div>
            <label class="altdecoratief">
                <input type="checkbox" name="decorative" value="1" data-alt-decorative @checked($panel['decorative'])>
                <span class="altdecoratief-tekst">{{ $t('alt.panel.decorative') }}<span class="altdecoratief-uitleg">{{ $t('alt.panel.decorative_hint') }}</span></span>
            </label>
        </div>
        <div class="metapaneel-voet">
            <div class="knoppen">
                <button type="submit" class="knop">{{ $panel['save'] }}</button>
                @if ($panel['skipUrl'] !== null)
                    <a class="tekstlink" href="{{ $panel['skipUrl'] }}">{{ $t('alt.panel.skip') }}</a>
                @endif
            </div>
            <p class="metapaneel-noot">{{ $panel['note'] }}</p>
        </div>
    </form>
</section>
