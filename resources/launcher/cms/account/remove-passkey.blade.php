{{--
    Een passkey verwijderen (design 9.10), once the editor confirmed it is them: what then happens, and the choice.
    Keeping the passkey has the focus, so a quick Enter changes nothing.
--}}
<dialog class="weghaaldialoog accountdialoog" id="made-cms-account-dialoog" aria-labelledby="made-cms-account-dialoog-kop" data-dialog data-close="{{ $dialog['closeUrl'] }}" open>
    <div class="weghaaldialoog-kop">
        <span class="weghaaldialoog-stap">{{ $t('account.page.passkey.remove.step') }}</span>
        <h2 id="made-cms-account-dialoog-kop">{{ $t('account.page.passkey.remove.title', ['name' => $dialog['name']]) }}</h2>
        <p class="weghaaldialoog-tekst">{{ $dialog['intro'] }}</p>
    </div>
    <ul class="gevolgen">
        <li><span class="bol let" aria-hidden="true"></span><span>{{ $t('account.page.passkey.remove.points.device') }}</span></li>
        <li><span class="bol" aria-hidden="true"></span><span>{{ $t('account.page.passkey.remove.points.mail') }}</span></li>
    </ul>
    <div class="knoppen">
        <form method="post" action="{{ $dialog['url'] }}">
            @csrf
            @method('DELETE')
            <button type="submit" class="knop">{{ $t('account.page.passkey.remove.submit') }}</button>
        </form>
        <a class="tekstlink" href="{{ $dialog['closeUrl'] }}" autofocus>{{ $t('account.page.passkey.remove.cancel') }}</a>
    </div>
</dialog>
