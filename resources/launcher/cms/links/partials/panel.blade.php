{{--
    The open destination beside the list (design 9.3): how it stands, where it is with the text of each link, and how it
    opens in every place that does not choose for itself. A place links to its strip in the edit shell, for an editor
    who opens the screen of its page.
--}}
<section class="kaart metapaneel linkpaneel" id="{{ $anchor }}" tabindex="-1" aria-labelledby="made-cms-link-kop">
    <div class="metapaneel-titel">
        <span class="eyebrow">{{ $panel['kind'] }}</span>
        <h2 id="made-cms-link-kop" class="linkpaneel-naam">{{ $panel['title'] }}</h2>
        <p class="linkpaneel-stand"><span class="deurrij-bol {{ $panel['tone'] }}" aria-hidden="true"></span>{{ $panel['standing'] }}</p>
        @if ($panel['open'] !== null || $panel['checkUrl'] !== null)
            <div class="linkpaneel-acties">
                @if ($panel['checkUrl'] !== null)
                    <form method="post" action="{{ $panel['checkUrl'] }}">
                        @csrf
                        @include('made-cms-package-launcher::cms.links.partials.address', ['fields' => $panel['fields']])
                        <button type="submit" class="actie klein">{{ $t('links.screen.panel.check_now') }}</button>
                    </form>
                @endif
                @if ($panel['open'] !== null)
                    <a class="tekstlink klein" href="{{ $panel['open']['url'] }}"@if ($panel['open']['newTab']) target="_blank" rel="noopener noreferrer"@endif>{{ $panel['open']['label'] }}@if ($panel['open']['newTab'])<span class="sr-only"> {{ $t('links.screen.panel.open.new_tab') }}</span>@endif</a>
                @endif
            </div>
        @endif
    </div>

    @include('made-cms-package-launcher::cms.redirects.partials.done')

    @if ($panel['note'] !== null)
        <div class="melding let">
            <span class="bol let" aria-hidden="true"></span>
            <span class="melding-tekst">{{ $panel['note'] }}</span>
        </div>
    @endif

    <div class="linkplekken">
        <h3 class="eyebrow">{{ $panel['placesHeading'] }}</h3>
        @if ($panel['places'] !== [])
            <ul class="linkplekken-lijst" role="list">
                @foreach ($panel['places'] as $place)
                    @include('made-cms-package-launcher::cms.links.partials.place')
                @endforeach
            </ul>
        @endif
        @if ($panel['morePlaces'] !== [])
            <details class="linkplekken-meer">
                <summary class="tekstlink klein">{{ $panel['morePlacesLabel'] }}</summary>
                <ul class="linkplekken-lijst" role="list">
                    @foreach ($panel['morePlaces'] as $place)
                        @include('made-cms-package-launcher::cms.links.partials.place')
                    @endforeach
                </ul>
            </details>
        @endif
        @if ($panel['redirects'] !== null)
            <p class="klein">{{ $panel['redirects']['text'] }}@if ($panel['redirects']['url'] !== null) <a class="tekstlink klein" href="{{ $panel['redirects']['url'] }}">{{ $t('links.screen.panel.redirects_link') }}</a>@endif</p>
        @endif
    </div>

    @if ($panel['replace'] !== null)
        @include('made-cms-package-launcher::cms.links.partials.replace', ['replace' => $panel['replace']])
    @endif

    @if ($panel['program'] !== null)
        <p class="klein">{{ $panel['program'] }}</p>
    @endif

    @if ($panel['form'] !== null)
        <form class="linkopties" method="post" action="{{ $panel['form']['url'] }}">
            @csrf
            @method('PUT')
            @include('made-cms-package-launcher::cms.links.partials.address', ['fields' => $panel['fields']])
            <fieldset>
                <legend>{{ $panel['form']['legend'] }}</legend>
                @foreach ($panel['form']['rel'] as $option)
                    <label class="linkoptie">
                        <input type="checkbox" name="rel[]" value="{{ $option['value'] }}" @checked($option['on'])>
                        <span><strong>{{ $option['value'] }}</strong><span class="klein">{{ $option['text'] }}</span></span>
                    </label>
                @endforeach
                <label class="linkoptie">
                    <input type="checkbox" name="new_tab" value="1" @checked($panel['form']['newTab'])>
                    <span><strong>{{ $t('links.screen.panel.options.new_tab') }}</strong><span class="klein">{{ $t('links.screen.panel.options.new_tab_text') }}</span></span>
                </label>
            </fieldset>
            <div class="metapaneel-voet linkopties-voet">
                <button type="submit" class="knop">{{ $panel['form']['submit'] }}</button>
                <p class="metapaneel-noot">@if ($panel['form']['own'] !== null){{ $panel['form']['own'] }} @endif{{ $t('links.screen.panel.save_note') }}</p>
            </div>
        </form>
    @endif
</section>
