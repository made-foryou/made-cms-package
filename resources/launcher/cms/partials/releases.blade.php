{{--
    The versions of Wat is er nieuw (design 1.10), the newest first: $cards from Http\Cms\ReleaseNoteCards, $form "pagina"
    (a card per version, everything open) or "paneel" (the versions under each other in the panel).
--}}
<div class="uitgaven uitgaven-{{ $form }}">
    @foreach ($cards as $card)
        <section class="uitgave" aria-label="{{ $t('whats_new.version', ['number' => $card['number']]) }}">
            <div class="uitgavekop">
                <span @class(['uitgavepil', 'nu' => $card['current']])>{{ $t('whats_new.version', ['number' => $card['number']]) }}</span>
                <span class="uitgavemeta">{{ $card['current'] ? $t('whats_new.current', ['date' => $card['date']]) : $card['date'] }}</span>
            </div>
            <h3 class="uitgavetitel">{{ $card['title'] }}</h3>
            @if ($card['lead'] !== '')
                <p class="uitgavelead">{{ $card['lead'] }}</p>
            @endif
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
                                    <a class="uitgave-link" href="{{ $item['link']['url'] }}">{{ $item['link']['label'] }}<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14"/><path d="M13 6l6 6-6 6"/></svg></a>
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
        </section>
    @endforeach
</div>
