{{--
    The versions of Wat is er nieuw (design 1.10), the newest first: $cards from Http\Cms\ReleaseNoteCards, $form "pagina"
    (a card per version, design 1.5) or "paneel" (the versions under each other in the panel, design 1.2). In both a
    version that is not open shows its title and lead, and every version but the one that runs folds with its button.
    The server renders a version folded and the button hidden: whats-new.js shows the button and opens and closes, so
    without a script nothing folds away while the page loads and no button stands there that does nothing. In the edit
    shell ($editing) a link opens its screen in a new tab, so the editing stays where it is.
--}}
@php
    $editing ??= false;
@endphp
<div class="uitgaven uitgaven-{{ $form }}">
    @foreach ($cards as $card)
        @php
            $folds = ! $card['current'];
            $folded = ! $card['open'];
            $contents = 'made-cms-versie-'.str_replace('.', '-', $card['number']);
        @endphp
        <section class="uitgave" aria-label="{{ $t('whats_new.version', ['number' => $card['number']]) }}">
            <div class="uitgavekop">
                <span @class(['uitgavepil', 'nu' => $card['current']])>{{ $t('whats_new.version', ['number' => $card['number']]) }}</span>
                <span class="uitgavemeta">{{ $card['current'] ? $t('whats_new.current', ['date' => $card['date']]) : $card['date'] }}</span>
            </div>
            <h3 class="uitgavetitel">{{ $card['title'] }}</h3>
            @if ($card['lead'] !== '')
                <p class="uitgavelead">{{ $card['lead'] }}</p>
            @endif
            <div class="uitgave-inhoud" id="{{ $contents }}"@if ($folded) hidden @endif>
                @if ($card['new'] !== [])
                    <div class="uitgavegroep">
                        <p class="eyebrow">{{ $t('whats_new.groups.new') }}</p>
                        <ul class="uitgave-items">
                            @foreach ($card['new'] as $item)
                                <li class="uitgave-item">
                                    <h4 class="uitgave-itemtitel">{{ $item['title'] }}</h4>
                                    @if ($item['text'] !== '')
                                        <p class="uitgave-itemtekst">{{ $item['text'] }}</p>
                                    @endif
                                    @if ($item['link'] !== null)
                                        @if ($editing)
                                            <a class="uitgave-link" href="{{ $item['link']['url'] }}" target="_blank" rel="noopener">{{ $item['link']['label'] }}<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M7 17L17 7"/><path d="M9 7h8v8"/></svg><span class="sr-only"> {{ $t('whats_new.panel.new_tab') }}</span></a>
                                        @else
                                            <a class="uitgave-link" href="{{ $item['link']['url'] }}">{{ $item['link']['label'] }}<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14"/><path d="M13 6l6 6-6 6"/></svg></a>
                                        @endif
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @foreach (['improved', 'fixed'] as $group)
                    @if ($card[$group] !== [])
                        <div class="uitgavegroep">
                            <p class="eyebrow">{{ $t('whats_new.groups.'.$group) }}</p>
                            <ul class="slashlijst">
                                @foreach ($card[$group] as $line)
                                    <li><span class="slashlijst-streep" aria-hidden="true"></span>{{ $line }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                @endforeach
            </div>
            @if ($folds)
                <button type="button" class="uitgave-meer" aria-expanded="{{ $card['open'] ? 'true' : 'false' }}" aria-controls="{{ $contents }}" data-whats-new-fold data-text-folded="{{ $t('whats_new.fold.open', ['number' => $card['number']]) }}" data-text-open="{{ $t('whats_new.fold.close') }}" hidden><span>{{ $card['open'] ? $t('whats_new.fold.close') : $t('whats_new.fold.open', ['number' => $card['number']]) }}</span><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 9l6 6 6-6"/></svg></button>
            @endif
        </section>
    @endforeach
</div>
