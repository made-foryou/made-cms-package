{{--
    The window of the recovery codes after they were shown: they show once, so it says where new ones are made.
--}}
<dialog class="weghaaldialoog accountdialoog" id="made-cms-account-dialoog" aria-labelledby="made-cms-account-dialoog-kop" data-dialog data-close="{{ $dialog['closeUrl'] }}" open>
    <div class="weghaaldialoog-kop">
        <h2 id="made-cms-account-dialoog-kop">{{ $t('account.page.two_factor.codes.gone_title') }}</h2>
        <p class="weghaaldialoog-tekst">{{ $t('account.page.two_factor.codes.gone') }}</p>
    </div>
    <div class="knoppen">
        <a class="knop" href="{{ $dialog['manageUrl'] }}" autofocus>{{ $t('account.page.two_factor.codes.manage') }}</a>
        <a class="tekstlink" href="{{ $dialog['closeUrl'] }}">{{ $t('account.page.two_factor.codes.close') }}</a>
    </div>
</dialog>
