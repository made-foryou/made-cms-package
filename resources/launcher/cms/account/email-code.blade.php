{{--
    The code from the mail on the new address, step 2 of 2 (design 5.11), while this browser waits for one. Until the
    code is in, the old address keeps working; cancelling leaves the code to expire, and a new code starts from the
    window of the new address again, with the address filled in.
--}}
<dialog class="weghaaldialoog accountdialoog" id="made-cms-account-dialoog" aria-labelledby="made-cms-account-dialoog-kop" data-dialog data-close="{{ $dialog['closeUrl'] }}" open>
    <div class="weghaaldialoog-kop">
        <span class="weghaaldialoog-stap">{{ $t('account.page.email.code.label') }}</span>
        <h2 id="made-cms-account-dialoog-kop">{{ $t('account.page.email.code.title') }}</h2>
        <p class="weghaaldialoog-tekst">{{ $t('account.page.email.code.intro') }}</p>
    </div>
    <form method="post" action="{{ $dialog['url'] }}" class="accountdialoog-formulier">
        @csrf
        <div class="melding" role="status"><span class="bol" aria-hidden="true"></span><span class="melding-tekst">{{ $dialog['sent'] }}</span></div>
        <div class="velden">
            @include('made-cms-package-launcher::cms.pages.partials.field', ['name' => 'code', 'autocomplete' => 'one-time-code', 'label' => $t('account.page.email.code.field'), 'value' => '', 'required' => true, 'attributes' => 'inputmode="numeric" spellcheck="false" autofocus'])
        </div>
        <div class="knoppen">
            <button type="submit" class="knop">{{ $t('account.page.email.code.submit') }}</button>
            <a class="tekstlink" href="{{ $dialog['resendUrl'] }}">{{ $t('account.page.email.code.resend') }}</a>
            <a class="tekstlink" href="{{ $dialog['closeUrl'] }}">{{ $t('account.page.email.cancel') }}</a>
        </div>
    </form>
</dialog>
