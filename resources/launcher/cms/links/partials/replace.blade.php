{{--
    "Vervang" (design 9.4): every place of the open destination goes to a page of the site or an address, at once and
    without publishing. Open while the destination is broken, and after a refusal with its reason.
--}}
@php
    $replaceErrors = ['to', 'to_kind', 'page', 'address'];
    $toKind = old('to_kind', $replace['toKind']);
    $chosen = (string) old('page', '');
@endphp
<details class="bevestig linkvervang" id="{{ $replace['anchor'] }}"@if ($replace['open'] || $errors->hasAny($replaceErrors)) open @endif>
    <summary class="knop stil">{{ $t('links.screen.replace.summary') }}</summary>
    <form method="post" action="{{ $replace['url'] }}">
        @csrf
        @include('made-cms-package-launcher::cms.links.partials.address', ['fields' => $replace['fields']])
        <fieldset @class(['veld', 'redirectnaar', 'fout' => $errors->hasAny($replaceErrors)])>
            <legend>{{ $t('links.screen.replace.legend') }}</legend>
            <div class="segmenten" role="radiogroup" aria-label="{{ $t('links.screen.replace.kinds') }}">
                <label class="segment"><input type="radio" name="to_kind" value="page" @checked($toKind === 'page')><span>{{ $t('links.screen.replace.page') }}</span></label>
                <label class="segment"><input type="radio" name="to_kind" value="address" @checked($toKind !== 'page')><span>{{ $t('links.screen.replace.address') }}</span></label>
            </div>
            <div class="redirectnaar-pagina">
                <label class="sr-only" for="made-cms-vervang-pagina">{{ $t('links.screen.replace.page') }}</label>
                <select id="made-cms-vervang-pagina" name="page" aria-describedby="made-cms-vervang-pagina-hint">
                    @foreach ($replace['destinations'] as $destination)
                        <option value="{{ $destination['id'] }}" @selected((string) $destination['id'] === $chosen)>{{ $destination['label'] }}</option>
                    @endforeach
                </select>
                <p class="veld-hint" id="made-cms-vervang-pagina-hint">{{ $t('links.screen.replace.page_hint') }}</p>
            </div>
            <div class="redirectnaar-adres">
                <label class="sr-only" for="made-cms-vervang-adres">{{ $t('links.screen.replace.address') }}</label>
                <input id="made-cms-vervang-adres" type="text" name="address" value="{{ old('address', $replace['address']) }}" placeholder="/pad of https://…" autocomplete="off" spellcheck="false" aria-describedby="made-cms-vervang-adres-hint">
                <p class="veld-hint" id="made-cms-vervang-adres-hint">{{ $t('links.screen.replace.address_hint') }}</p>
            </div>
            @foreach ($replaceErrors as $field)
                @error($field)
                    <p class="veld-fout">{{ $message }}</p>
                @enderror
            @endforeach
        </fieldset>
        <div class="metapaneel-voet linkopties-voet">
            <button type="submit" class="knop">{{ $replace['submit'] }}</button>
            <p class="metapaneel-noot">{{ $replace['note'] }}</p>
        </div>
    </form>
</details>
