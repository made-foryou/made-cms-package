{{--
    Tweestapsverificatie beheren (design 5.7), once the editor confirmed it is them: since when it is on, the recovery
    codes left, new codes and turning it off. Without the app the editor turns it off here; confirming works by mail.
--}}
<dialog class="weghaaldialoog accountdialoog" id="made-cms-account-dialoog" aria-labelledby="made-cms-account-dialoog-kop" data-dialog data-close="{{ $dialog['closeUrl'] }}" open>
    <div class="weghaaldialoog-kop">
        <span class="weghaaldialoog-stap">{{ $t('account.page.login.two_factor.label') }}</span>
        <h2 id="made-cms-account-dialoog-kop">{{ $dialog['title'] }}</h2>
        <p class="weghaaldialoog-tekst">{{ $t('account.page.two_factor.manage.intro') }}</p>
    </div>
    <div class="tweestaps-codes">
        <span class="tweestaps-codes-naam">{{ $t('account.page.two_factor.manage.codes') }}</span>
        <span class="tweestaps-codes-uitleg">{{ $dialog['left'] }}</span>
        <form method="post" action="{{ $dialog['regenerateUrl'] }}">
            @csrf
            <button type="submit" class="knop stil">{{ $t('account.page.two_factor.manage.regenerate') }}</button>
        </form>
        <p class="accountdialoog-noot">{{ $t('account.page.two_factor.manage.regenerate_hint') }}</p>
    </div>
    <p class="accountdialoog-noot">{{ $t('account.page.two_factor.manage.lost') }}</p>
    <div class="knoppen">
        <a class="knop" href="{{ $dialog['closeUrl'] }}" autofocus>{{ $t('account.page.two_factor.manage.close') }}</a>
        <form method="post" action="{{ $dialog['disableUrl'] }}" class="accountdialoog-weg">
            @csrf
            @method('DELETE')
            <button type="submit" class="tekstlink alarm">{{ $t('account.page.two_factor.manage.disable') }}</button>
        </form>
    </div>
</dialog>
