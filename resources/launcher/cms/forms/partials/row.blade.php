{{-- A form in the list (design Formulieren 1.1): what it is, how much came in, how it stands, and under it what happens with a submission and what goes wrong with its mail. --}}
<li class="boomrij formulierrij" id="{{ $row['id'] }}">
    <span @class(['formulierrij-icoon', 'concept' => $row['draft']]) aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M20.5 11.5a8 8 0 0 1-11.8 7L4 20l1.4-4.4A8 8 0 1 1 20.5 11.5z"/><path d="M9 10h7"/><path d="M9 13.5h4.5"/></svg></span>
    <span class="boomrij-tekst">
        <strong class="formulierrij-naam">{{ $row['name'] }}</strong>
        <span class="formulierrij-over">{{ $row['about'] }}</span>
    </span>
    @if ($row['received'] !== null)
        <span class="formulierrij-aantal">
            <strong>{{ $row['received'] }}</strong>
            @if ($row['last'] !== null)
                <span>{{ $row['last'] }}</span>
            @endif
        </span>
    @endif
    <span @class(['status', 'live' => $row['live']])>{{ $row['state'] }}</span>
    @if ($row['recipient'] !== null || $row['confirms'] || $row['warning'] !== null || $row['done'] !== null)
        <div class="formulierrij-onder">
            @if ($row['recipient'] !== null || $row['confirms'])
                <p class="formulierrij-daarna">
                    <span>{{ $t('forms.screen.steps.then') }}</span>
                    @if ($row['recipient'] !== null)
                        <span class="formulierrij-stap"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3" y="5.5" width="18" height="13" rx="2.5"/><path d="M4 8l8 5.5L20 8"/></svg><span>{{ $row['recipient'] }}</span></span>
                    @endif
                    @if ($row['confirms'])
                        <span class="formulierrij-stap"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M9.5 7.5L4.5 12l5 4.5"/><path d="M4.5 12h8.5a6.5 6.5 0 0 1 6.5 6.5"/></svg><span>{{ $t('forms.screen.steps.confirmation') }}</span></span>
                    @endif
                </p>
            @endif
            @if ($row['done'] !== null)
                <p @class(['bericht', 'fout' => ! $row['done']['worked']]) role="{{ $row['done']['worked'] ? 'status' : 'alert' }}">{{ $row['done']['text'] }}</p>
            @endif
            @if ($row['warning'] !== null)
                <div class="formulierrij-alarm">
                    <p><strong>{{ $row['warning']['heading'] }}</strong> {{ $row['warning']['text'] }}</p>
                    @if ($row['resendUrl'] !== null)
                        <form method="post" action="{{ $row['resendUrl'] }}">
                            @csrf
                            <button type="submit" class="actie klein" aria-label="{{ $t('forms.screen.resend_label', ['form' => $row['name']]) }}">{{ $t('forms.screen.resend') }}</button>
                        </form>
                    @endif
                </div>
            @endif
        </div>
    @endif
</li>
