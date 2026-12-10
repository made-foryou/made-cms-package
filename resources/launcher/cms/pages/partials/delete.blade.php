{{--
    Removing a page (design 17.10–17.10c): a dialog that cms.js opens modally and that stands open in the page without
    it. Every step is an address of the screen of the page, so it works with plain forms: where its visitors go, then
    what removing it does, with the destination chosen sent along.
--}}
@php
    $check = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12l5 5L20 7"/></svg>';
@endphp
<dialog class="weghaaldialoog" id="made-cms-weghalen-dialoog" aria-labelledby="made-cms-weghalen-kop" data-dialog data-close="{{ $dialog['closeUrl'] }}" open>
    <div class="weghaaldialoog-kop">
        <span class="weghaaldialoog-stap">{{ $dialog['label'] }}</span>
        <h2 id="made-cms-weghalen-kop">{{ $dialog['heading'] }}</h2>
        @if ($dialog['step'] === 'ask')
            <p class="weghaaldialoog-tekst">{{ $dialog['intro'] }}</p>
        @else
            <p class="weghaaldialoog-tekst">{{ $dialog['summary'] }}</p>
        @endif
    </div>
    @if ($dialog['step'] === 'ask')
        <form method="get" action="{{ $dialog['formUrl'] }}" data-weghalen-keuze>
            <input type="hidden" name="delete" value="confirm">
            <fieldset class="keuzes">
                <legend class="sr-only">{{ $dialog['legend'] }}</legend>
                @foreach ($dialog['choices'] as $choice)
                    <label class="keuzekaart weghaalkeuze">
                        <input type="radio" name="to" value="{{ $choice['value'] }}"{!! $choice['checked'] ? ' checked autofocus' : '' !!}>
                        <span class="keuzekaart-tekst">
                            <span class="keuzekaart-naam">{{ $choice['name'] }}</span>
                            <span class="keuzekaart-uitleg">{{ $choice['explanation'] }}</span>
                            @if ($choice['options'] !== null)
                                <select class="weghaalkeuze-pagina" name="page" aria-label="{{ $dialog['otherLabel'] }}">
                                    @foreach ($choice['options'] as $group)
                                        @if ($group['label'] !== null)
                                            <optgroup label="{{ $group['label'] }}">
                                        @endif
                                        @foreach ($group['options'] as $option)
                                            <option value="{{ $option['id'] }}"{!! $option['selected'] ? ' selected' : '' !!}>{{ $option['label'] }}</option>
                                        @endforeach
                                        @if ($group['label'] !== null)
                                            </optgroup>
                                        @endif
                                    @endforeach
                                </select>
                            @endif
                        </span>
                        <span class="vink" aria-hidden="true">{!! $check !!}</span>
                    </label>
                @endforeach
            </fieldset>
            <div class="knoppen">
                <button type="submit" class="knop">{{ $dialog['next'] }}</button>
                <a class="tekstlink" href="{{ $dialog['closeUrl'] }}">{{ $dialog['cancel'] }}</a>
            </div>
        </form>
    @else
        <ul class="gevolgen">
            @foreach ($dialog['consequences'] as $consequence)
                <li><span @class(['bol', $consequence['tone'] => $consequence['tone'] !== '']) aria-hidden="true"></span><span>{{ $consequence['text'] }}</span></li>
            @endforeach
        </ul>
        @error('destination')
            <p class="veld-fout" role="alert">{{ $message }}</p>
        @enderror
        <div class="knoppen">
            <form method="post" action="{{ $dialog['destroyUrl'] }}">
                @csrf
                @method('DELETE')
                <input type="hidden" name="destination" value="{{ $dialog['destination'] ?? '' }}">
                <button type="submit" class="knop gevaar">{{ $dialog['confirm'] }}</button>
            </form>
            @if ($dialog['backUrl'] !== null)
                <a class="knop stil" href="{{ $dialog['backUrl'] }}">{{ $dialog['back'] }}</a>
            @endif
            <a class="tekstlink" href="{{ $dialog['closeUrl'] }}" autofocus>{{ $dialog['keep'] }}</a>
        </div>
    @endif
</dialog>
