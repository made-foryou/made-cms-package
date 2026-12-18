{{--
    A new address, step 1 of 2 (design 5.10), once the editor confirmed it is them: a code goes to the new address and
    only that code changes it. A code that no longer works comes back here, with why above the field.
--}}
<dialog class="weghaaldialoog accountdialoog" id="made-cms-account-dialoog" aria-labelledby="made-cms-account-dialoog-kop" data-dialog data-close="{{ $dialog['closeUrl'] }}" open>
    <div class="weghaaldialoog-kop">
        <span class="weghaaldialoog-stap">{{ $t('account.page.email.new.label') }}</span>
        <h2 id="made-cms-account-dialoog-kop">{{ $t('account.page.email.new.title') }}</h2>
        <p class="weghaaldialoog-tekst">{{ $t('account.page.email.new.intro') }}</p>
    </div>
    <form method="post" action="{{ $dialog['url'] }}" class="accountdialoog-formulier">
        @csrf
        @error('code')
            <p class="veld-fout" role="alert">{{ $message }}</p>
        @enderror
        <div class="velden">
            @include('made-cms-package-launcher::cms.pages.partials.field', ['name' => 'email', 'inputType' => 'email', 'autocomplete' => 'email', 'label' => $t('account.page.email.new.field'), 'hint' => $t('account.page.email.new.hint'), 'value' => $dialog['email'], 'required' => true, 'attributes' => 'maxlength="255" spellcheck="false" autofocus'])
        </div>
        <div class="knoppen">
            <button type="submit" class="knop">{{ $t('account.page.email.new.send') }}</button>
            <a class="tekstlink" href="{{ $dialog['closeUrl'] }}">{{ $t('account.page.email.cancel') }}</a>
        </div>
    </form>
</dialog>
