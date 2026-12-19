{{--
    Passkey toevoegen (design 9.2), once the editor confirmed it is them. The button hands the browser the options; the
    script shows waiting for the device (9.3) and what went wrong (9.7 to 9.9, the limit, a refusal) from the templates
    below, in place of the view. Every template names the heading the dialog is labelled by.
--}}
@php
    $failed = fn (string $text, bool $retry = true): array => ['text' => $text, 'retry' => $retry];
@endphp
<dialog class="weghaaldialoog accountdialoog passkeydialoog" id="made-cms-account-dialoog" aria-labelledby="made-cms-account-dialoog-kop" data-dialog data-close="{{ $dialog['closeUrl'] }}" data-passkey="{{ json_encode($dialog['config'], JSON_THROW_ON_ERROR) }}" open>
    @csrf
    <div class="passkeydialoog-inhoud" data-passkey-view>
        <div class="weghaaldialoog-kop">
            <span class="weghaaldialoog-stap">{{ $t('account.page.passkey.add.step') }}</span>
            <h2 id="made-cms-account-dialoog-kop">{{ $t('account.page.passkey.add.title') }}</h2>
            <p class="weghaaldialoog-tekst">{{ $t('account.page.passkey.add.intro') }}</p>
        </div>
        <ul class="gevolgen">
            @foreach (['code', 'site', 'private', 'lost'] as $point)
                <li><span class="bol goed" aria-hidden="true"></span><span>{{ $t('account.page.passkey.add.points.'.$point, ['site' => $dialog['site']]) }}</span></li>
            @endforeach
        </ul>
        <div class="knoppen">
            <button type="button" class="knop" data-passkey-add autofocus>{{ $t('account.page.passkey.add.submit') }}</button>
            <a class="tekstlink" href="{{ $dialog['closeUrl'] }}">{{ $t('account.page.passkey.add.cancel') }}</a>
        </div>
        <p class="accountdialoog-noot">{{ $t('account.page.passkey.add.note') }}</p>
    </div>

    <template data-passkey-template="waiting">
        <div class="weghaaldialoog-kop">
            <span class="weghaaldialoog-stap">{{ $t('account.page.passkey.add.step') }}</span>
            <h2 id="made-cms-account-dialoog-kop" tabindex="-1" data-focus>{{ $t('account.page.passkey.waiting.title') }}</h2>
            <p class="weghaaldialoog-tekst">{{ $t('account.page.passkey.waiting.text') }}</p>
        </div>
        <p class="passkey-wachten" role="status"><span class="passkey-puls" aria-hidden="true"></span><span><strong>{{ $t('account.page.passkey.waiting.status') }}</strong> {{ $t('account.page.passkey.waiting.hint') }}</span></p>
        <div class="knoppen">
            <a class="tekstlink" href="{{ $dialog['closeUrl'] }}">{{ $t('account.page.passkey.waiting.cancel') }}</a>
        </div>
    </template>

    @foreach ([
        'cancelled' => $failed($t('account.page.passkey.failed.cancelled')),
        'invalid' => $failed($t('account.page.passkey.failed.invalid')),
        'throttled' => $failed(''),
    ] as $failure => $shown)
        <template data-passkey-template="{{ $failure }}">
            <div class="weghaaldialoog-kop">
                <span class="weghaaldialoog-stap">{{ $t('account.page.passkey.failed.label') }}</span>
                <h2 id="made-cms-account-dialoog-kop">{{ $t('account.page.passkey.failed.title') }}</h2>
                <p class="weghaaldialoog-tekst" role="alert" @if ($shown['text'] === '') data-passkey-message @endif>{{ $shown['text'] }}</p>
            </div>
            <div class="knoppen">
                <button type="button" class="knop" data-passkey-add data-focus>{{ $t('account.page.passkey.failed.retry') }}</button>
                <a class="tekstlink" href="{{ $dialog['closeUrl'] }}">{{ $t('account.page.passkey.failed.close') }}</a>
            </div>
        </template>
    @endforeach

    @foreach (['exists', 'unsupported', 'too_many'] as $failure)
        @php($key = $failure === 'too_many' ? 'full' : $failure)
        <template data-passkey-template="{{ $failure }}">
            <div class="weghaaldialoog-kop">
                <span class="weghaaldialoog-stap">{{ $t('account.page.passkey.failed.label') }}</span>
                <h2 id="made-cms-account-dialoog-kop">{{ $t('account.page.passkey.'.$key.'.title') }}</h2>
                <p class="weghaaldialoog-tekst" role="alert">{{ $t('account.page.passkey.'.$key.'.text', ['max' => $dialog['max']]) }}</p>
            </div>
            @if ($key !== 'full')
                <p class="accountdialoog-noot">{{ $t('account.page.passkey.'.$key.'.note') }}</p>
            @endif
            <div class="knoppen">
                <a class="knop stil" href="{{ $dialog['closeUrl'] }}" data-focus>{{ $t('account.page.passkey.failed.close') }}</a>
            </div>
        </template>
    @endforeach
</dialog>

@push('scripts')
    <script type="module" src="{{ $dialog['script'] }}"@if ($nonce) nonce="{{ $nonce }}"@endif></script>
@endpush
