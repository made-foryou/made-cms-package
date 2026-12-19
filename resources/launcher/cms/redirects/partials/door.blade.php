{{-- One dead door in a list of the screen Redirects: its address, its visits and the destination the CMS proposes. --}}
<li>
    <a @class(['metarij', 'deurrij', 'open' => $door['open']]) href="{{ $door['url'] }}"@if ($door['open']) aria-current="true"@endif>
        <span class="deurrij-bol {{ $door['dot'] }}" aria-hidden="true"></span>
        <span class="metarij-tekst">
            <span class="deurrij-pad"><span class="sr-only">{{ $door['severity'] }}: </span>{{ $door['path'] }}</span>
            <span class="metarij-pad">{{ $door['meta'] }}</span>
        </span>
        <span class="deurrij-voorstel">
            <span>{{ $t('redirects.screen.doors.suggestion') }}</span>
            <span class="deurrij-doel">{{ $door['suggestion'] }}</span>
        </span>
    </a>
</li>
