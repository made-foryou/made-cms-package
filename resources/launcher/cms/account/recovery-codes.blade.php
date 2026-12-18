{{--
    The recovery codes (design 5.6, step 2), on the page right after they were made only: to copy, download or print,
    and Klaar once the editor ticked that they kept them. Downloading is a plain link the server made; copying and
    printing need a script and show only with one. The print styles print the codes alone.
--}}
<dialog class="weghaaldialoog accountdialoog" id="made-cms-account-dialoog" aria-labelledby="made-cms-account-dialoog-kop" data-dialog data-close="{{ $dialog['doneUrl'] }}" open>
    <div class="weghaaldialoog-kop">
        @if ($dialog['enabled'])
            <span class="weghaaldialoog-stap">{{ $t('account.page.two_factor.codes.label') }}</span>
        @endif
        <h2 id="made-cms-account-dialoog-kop">{{ $t('account.page.two_factor.codes.title') }}</h2>
    </div>
    <div class="melding accountmelding" role="status"><span class="bol goed" aria-hidden="true"></span><span class="melding-tekst">{{ $t('account.page.two_factor.codes.'.($dialog['enabled'] ? 'enabled' : 'regenerated')) }}</span></div>
    <p class="weghaaldialoog-tekst">{{ $t('account.page.two_factor.codes.intro') }}</p>
    <div class="herstelcodes-blok" data-copy-frame data-print-area>
        <ol class="herstelcodes" aria-label="{{ $t('account.page.two_factor.codes.list') }}" data-copy-source data-copy-text="{{ implode("\n", $dialog['codes']) }}">
            @foreach ($dialog['codes'] as $code)
                <li class="herstelcode"><code>{{ $code }}</code></li>
            @endforeach
        </ol>
        <span class="tweestaps-knoppen">
            <button type="button" class="knop stil" data-copy data-copied="{{ $t('account.page.two_factor.codes.copied') }}" data-refused="{{ $t('account.page.two_factor.codes.copy_refused') }}" hidden>{{ $t('account.page.two_factor.codes.copy') }}</button>
            <a class="knop stil" href="{{ $dialog['download'] }}" download="{{ $t('account.page.two_factor.codes.file_name') }}">{{ $t('account.page.two_factor.codes.download') }}</a>
            <button type="button" class="knop stil" data-print hidden>{{ $t('account.page.two_factor.codes.print') }}</button>
            <span class="tweestaps-status" role="status" data-copy-status></span>
        </span>
    </div>
    <form method="get" action="{{ $dialog['doneUrl'] }}" class="accountdialoog-formulier">
        <label class="vinkje">
            <input type="checkbox" required>
            <span>{{ $t('account.page.two_factor.codes.saved') }}</span>
        </label>
        <div class="knoppen">
            <button type="submit" class="knop">{{ $t('account.page.two_factor.codes.'.($dialog['enabled'] ? 'done_enabled' : 'done')) }}</button>
        </div>
    </form>
</dialog>
