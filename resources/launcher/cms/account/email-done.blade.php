{{--
    The address changed (design 5.12), right after the change only: where the login codes go from now on, and that the
    old address got the mail with "Dit was ik niet".
--}}
<dialog class="weghaaldialoog accountdialoog" id="made-cms-account-dialoog" aria-labelledby="made-cms-account-dialoog-kop" data-dialog data-close="{{ $dialog['closeUrl'] }}" open>
    <div class="weghaaldialoog-kop">
        <span class="weghaaldialoog-stap">{{ $t('account.page.email.done.label') }}</span>
        <h2 id="made-cms-account-dialoog-kop">{{ $t('account.page.email.done.title') }}</h2>
        <p class="weghaaldialoog-tekst">{{ $t('account.page.email.done.intro') }}</p>
    </div>
    <ul class="gevolgen">
        <li><span class="bol goed" aria-hidden="true"></span><span>{{ $t('account.page.email.done.new', ['email' => $dialog['email']]) }}</span></li>
        <li><span class="bol let" aria-hidden="true"></span><span>{{ $t('account.page.email.done.old', ['email' => $dialog['previous']]) }}</span></li>
    </ul>
    <div class="knoppen">
        <a class="knop" href="{{ $dialog['closeUrl'] }}" autofocus>{{ $t('account.page.email.done.close') }}</a>
    </div>
</dialog>
