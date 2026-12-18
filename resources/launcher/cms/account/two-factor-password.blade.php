{{--
    Two factor without a password (design 5.8): it belongs to logging in with one, and a code by mail is a second step
    already. Setting a password first, or letting it be.
--}}
<dialog class="weghaaldialoog accountdialoog" id="made-cms-account-dialoog" aria-labelledby="made-cms-account-dialoog-kop" data-dialog data-close="{{ $dialog['closeUrl'] }}" open>
    <div class="weghaaldialoog-kop">
        <span class="weghaaldialoog-stap">{{ $t('account.page.login.two_factor.label') }}</span>
        <h2 id="made-cms-account-dialoog-kop">{{ $t('account.page.two_factor.password.title') }}</h2>
        <p class="weghaaldialoog-tekst">{{ $t('account.page.two_factor.password.intro') }}</p>
    </div>
    <div class="melding accountmelding"><span class="bol let" aria-hidden="true"></span><span class="melding-tekst">{{ $t('account.page.two_factor.password.notice') }}</span></div>
    <div class="knoppen">
        <a class="knop" href="{{ $dialog['passwordUrl'] }}">{{ $t('account.page.two_factor.password.set') }}</a>
        <a class="tekstlink" href="{{ $dialog['closeUrl'] }}" autofocus>{{ $t('account.page.two_factor.password.cancel') }}</a>
    </div>
</dialog>
