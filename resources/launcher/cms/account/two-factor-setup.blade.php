{{--
    Tweestapsverificatie aanzetten, step 1 of 2 (design 5.6), once the editor confirmed it is them: the code to scan,
    the key to type over and the field of a code from the app. The key stays the same in this browser until two factor
    is on; only then is it stored.
--}}
<dialog class="weghaaldialoog accountdialoog" id="made-cms-account-dialoog" aria-labelledby="made-cms-account-dialoog-kop" data-dialog data-close="{{ $dialog['closeUrl'] }}" open>
    <div class="weghaaldialoog-kop">
        <span class="weghaaldialoog-stap">{{ $t('account.page.two_factor.setup.label') }}</span>
        <h2 id="made-cms-account-dialoog-kop">{{ $t('account.page.two_factor.setup.title') }}</h2>
        <p class="weghaaldialoog-tekst">{{ $t('account.page.two_factor.setup.intro') }}</p>
    </div>
    <div class="tweestaps-scan">
        <div class="qr" role="img" aria-label="{{ $t('account.page.two_factor.setup.qr') }}">{!! $dialog['qr'] !!}</div>
        <div class="tweestaps-sleutel" data-copy-frame>
            <p class="accountdialoog-noot">{{ $t('account.page.two_factor.setup.scan') }}</p>
            <code class="sleutel" data-copy-source data-copy-text="{{ str_replace(' ', '', $dialog['key']) }}">{{ $dialog['key'] }}</code>
            <span class="tweestaps-knoppen">
                <button type="button" class="knop stil" data-copy data-copied="{{ $t('account.page.two_factor.setup.copied') }}" data-refused="{{ $t('account.page.two_factor.setup.copy_refused') }}" hidden>{{ $t('account.page.two_factor.setup.copy') }}</button>
                <span class="tweestaps-status" role="status" data-copy-status></span>
            </span>
        </div>
    </div>
    <form method="post" action="{{ $dialog['url'] }}" class="accountdialoog-formulier">
        @csrf
        <div class="velden">
            @include('made-cms-package-launcher::cms.pages.partials.field', ['name' => 'code', 'autocomplete' => 'one-time-code', 'label' => $t('account.page.two_factor.setup.field'), 'hint' => $t('account.page.two_factor.setup.hint'), 'value' => '', 'required' => true, 'attributes' => 'inputmode="numeric" pattern="[0-9]{6}" maxlength="6" spellcheck="false" autofocus'])
        </div>
        <div class="knoppen">
            <button type="submit" class="knop">{{ $t('account.page.two_factor.setup.submit') }}</button>
            <a class="tekstlink" href="{{ $dialog['closeUrl'] }}">{{ $t('account.page.two_factor.setup.cancel') }}</a>
        </div>
    </form>
</dialog>
