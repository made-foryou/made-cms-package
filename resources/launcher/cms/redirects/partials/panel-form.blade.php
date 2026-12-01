{{--
    The form of a redirect beside the list (design 17.6, 17.7): a new one by hand, or one to change, with how it was
    used, who made it and how it came about. "Naar" is a page of the site or a path or an address elsewhere; css shows
    the field of the choice. An expired redirect can be extended or made permanent; "Weghalen" asks first.
--}}
@php($toKind = (string) old('to_kind', $panel['toKind']))
@php($type = (string) old('type', $panel['type']))
@php($page = (string) old('page', (string) $panel['page']))
<section class="kaart metapaneel redirectpaneel" id="{{ $anchor }}" tabindex="-1" aria-labelledby="made-cms-redirect-kop">
    <div class="metapaneel-kop">
        <div class="metapaneel-titel">
            <span class="eyebrow">{{ $panel['eyebrow'] }}</span>
            <h2 id="made-cms-redirect-kop" class="redirectpaneel-pad">{{ $panel['heading'] }}</h2>
        </div>
        @if ($panel['pill'] !== null)
            <span @class(['pil', $panel['pillTone'] => $panel['pillTone'] !== null])>{{ $panel['pill'] }}</span>
        @endif
    </div>
    @include('made-cms-package-launcher::cms.redirects.partials.done')
    @if ($panel['usage'] !== null)
        <div class="redirectgebruik">
            <span class="redirectgebruik-regel"><span class="bol {{ $panel['usageTone'] }}" aria-hidden="true"></span>{{ $panel['usage'] }}</span>
            <span class="klein">{{ $panel['created'] }}</span>
            @if ($panel['origin'] !== null)
                <span class="klein">{{ $panel['origin'] }}</span>
            @endif
        </div>
    @endif
    @if ($panel['warning'] !== null)
        <div class="melding {{ $panel['warning']['tone'] }}">
            <span class="bol {{ $panel['warning']['tone'] }}" aria-hidden="true"></span>
            <span class="melding-tekst">{{ $panel['warning']['text'] }}</span>
        </div>
    @endif
    @if ($panel['expired'] !== null)
        <div class="melding let">
            <span class="bol let" aria-hidden="true"></span>
            <span class="melding-tekst"><strong>{{ $panel['expired']['title'] }}</strong> {{ $panel['expired']['text'] }}</span>
        </div>
        <div class="knoppen redirectverlopen">
            <form method="post" action="{{ $panel['expired']['extendUrl'] }}">
                @csrf
                <input type="hidden" name="filter" value="{{ $panel['filter'] }}">
                <button type="submit" class="actie">{{ $t('redirects.screen.form.extend') }}</button>
            </form>
            <form method="post" action="{{ $panel['expired']['permanentUrl'] }}">
                @csrf
                <input type="hidden" name="filter" value="{{ $panel['filter'] }}">
                <button type="submit" class="actie">{{ $t('redirects.screen.form.make_permanent') }}</button>
            </form>
        </div>
    @endif
    @if ($panel['chain'] !== null)
        <div class="melding let">
            <span class="bol let" aria-hidden="true"></span>
            <span class="melding-tekst">{{ $panel['chain']['text'] }} <a class="tekstlink" href="{{ $panel['chain']['url'] }}">{{ $t('redirects.screen.form.chain_link') }}</a></span>
        </div>
    @endif
    <form class="formulier" method="post" action="{{ $panel['action'] }}">
        @csrf
        @if ($panel['method'] === 'PUT')
            @method('PUT')
        @endif
        <input type="hidden" name="filter" value="{{ $panel['filter'] }}">
        <div class="velden">
            <div @class(['veld', 'fout' => $errors->has('from')])>
                <label for="made-cms-redirect-van">{{ $t('redirects.screen.form.from') }}</label>
                <input id="made-cms-redirect-van" type="text" name="from" value="{{ old('from', $panel['from']) }}" placeholder="/oud-adres" autocomplete="off" spellcheck="false" aria-describedby="made-cms-redirect-van-hint{{ $errors->has('from') ? ' made-cms-redirect-van-fout' : '' }}"@error('from') aria-invalid="true"@enderror>
                <p class="veld-hint" id="made-cms-redirect-van-hint">{{ $panel['fromHint'] }}</p>
                @error('from')
                    <p class="veld-fout" id="made-cms-redirect-van-fout">{{ $message }}</p>
                @enderror
            </div>
            <fieldset @class(['veld', 'redirectnaar', 'fout' => $errors->hasAny(['to', 'page', 'address', 'to_kind'])])>
                <legend>{{ $t('redirects.screen.form.to') }}</legend>
                <div class="segmenten" role="radiogroup" aria-label="{{ $t('redirects.screen.form.to_label') }}">
                    <label class="segment"><input type="radio" name="to_kind" value="page" @checked($toKind === 'page')><span>{{ $t('redirects.screen.form.to_page') }}</span></label>
                    <label class="segment"><input type="radio" name="to_kind" value="address" @checked($toKind !== 'page')><span>{{ $t('redirects.screen.form.to_address') }}</span></label>
                </div>
                <div class="redirectnaar-pagina">
                    <label class="sr-only" for="made-cms-redirect-pagina">{{ $t('redirects.screen.form.to_page') }}</label>
                    <select id="made-cms-redirect-pagina" name="page" aria-describedby="made-cms-redirect-pagina-hint">
                        @foreach ($panel['destinations'] as $destination)
                            <option value="{{ $destination['id'] }}" @selected((string) $destination['id'] === $page)>{{ $destination['label'] }}</option>
                        @endforeach
                    </select>
                    <p class="veld-hint" id="made-cms-redirect-pagina-hint">{{ $t('redirects.screen.form.to_page_hint') }}</p>
                </div>
                <div class="redirectnaar-adres">
                    <label class="sr-only" for="made-cms-redirect-adres">{{ $t('redirects.screen.form.to_address') }}</label>
                    <input id="made-cms-redirect-adres" type="text" name="address" value="{{ old('address', $panel['address']) }}" placeholder="/pad of https://…" autocomplete="off" spellcheck="false" aria-describedby="made-cms-redirect-adres-hint">
                    <p class="veld-hint" id="made-cms-redirect-adres-hint">{{ $t('redirects.screen.form.to_address_hint') }}</p>
                </div>
                @foreach (['to', 'to_kind', 'page', 'address'] as $field)
                    @error($field)
                        <p class="veld-fout">{{ $message }}</p>
                    @enderror
                @endforeach
            </fieldset>
            <fieldset class="redirecttype">
                <legend>{{ $t('redirects.screen.form.type') }}</legend>
                <div class="keuzes">
                    <label class="keuzekaart">
                        <input type="radio" name="type" value="permanent" @checked($type === 'permanent')>
                        <span class="keuzekaart-tekst">
                            <span class="keuzekaart-naam">{{ $t('redirects.screen.form.permanent') }}</span>
                            <span class="klein">{{ $t('redirects.screen.form.permanent_text') }}</span>
                        </span>
                    </label>
                    <label class="keuzekaart">
                        <input type="radio" name="type" value="temporary" @checked($type === 'temporary')>
                        <span class="keuzekaart-tekst">
                            <span class="keuzekaart-naam">{{ $t('redirects.screen.form.temporary') }}</span>
                            <span class="klein">{{ $t('redirects.screen.form.temporary_text') }}</span>
                        </span>
                    </label>
                </div>
                <div @class(['veld', 'redirecteinde', 'fout' => $errors->has('ends_on')])>
                    <label for="made-cms-redirect-einde">{{ $t('redirects.screen.form.ends_on') }}</label>
                    <input id="made-cms-redirect-einde" type="date" name="ends_on" value="{{ old('ends_on', $panel['endsOn']) }}" aria-describedby="made-cms-redirect-einde-hint{{ $errors->has('ends_on') ? ' made-cms-redirect-einde-fout' : '' }}"@error('ends_on') aria-invalid="true"@enderror>
                    <p class="veld-hint" id="made-cms-redirect-einde-hint">{{ $panel['endsOn'] === '' ? $t('redirects.screen.form.ends_on_hint') : $t('redirects.screen.form.ends_on_hint_set') }}</p>
                    @error('ends_on')
                        <p class="veld-fout" id="made-cms-redirect-einde-fout">{{ $message }}</p>
                    @enderror
                </div>
            </fieldset>
        </div>
        <div class="metapaneel-voet">
            <div class="knoppen">
                <button type="submit" class="knop">{{ $panel['submit'] }}</button>
                <a class="tekstlink" href="{{ $panel['cancelUrl'] }}">{{ $t('redirects.screen.form.cancel') }}</a>
            </div>
            <p class="metapaneel-noot">{{ $t('redirects.screen.form.note') }}</p>
        </div>
    </form>
    @if ($panel['delete'] !== null)
        <details class="bevestig redirectweghalen">
            <summary class="knop stil">{{ $t('redirects.screen.form.delete') }}</summary>
            <div class="melding let">
                <span class="bol let" aria-hidden="true"></span>
                <span class="melding-tekst"><strong>{{ $panel['delete']['title'] }}</strong> {{ $panel['delete']['question'] }}</span>
            </div>
            <form method="post" action="{{ $panel['delete']['url'] }}">
                @csrf
                @method('DELETE')
                <input type="hidden" name="filter" value="{{ $panel['filter'] }}">
                <div class="knoppen">
                    <button type="submit" class="knop gevaar">{{ $t('redirects.screen.form.delete_yes') }}</button>
                </div>
            </form>
        </details>
    @endif
</section>
