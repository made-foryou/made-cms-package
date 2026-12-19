{{--
    De naam van een passkey (design 9.4): right after adding it, with the name after the browser filled in and only a
    button that saves it, or later, through Naam wijzigen.
--}}
@php
    $field = 'made-cms-package-launcher::cms.pages.partials.field';
    $new = $dialog['new'];
@endphp
<dialog class="weghaaldialoog accountdialoog" id="made-cms-account-dialoog" aria-labelledby="made-cms-account-dialoog-kop" data-dialog data-close="{{ $dialog['closeUrl'] }}" open>
    <div class="weghaaldialoog-kop">
        <span class="weghaaldialoog-stap">{{ $t('account.page.passkey.name.'.($new ? 'step_new' : 'step')) }}</span>
        <h2 id="made-cms-account-dialoog-kop">{{ $t('account.page.passkey.name.'.($new ? 'title_new' : 'title')) }}</h2>
        <p class="weghaaldialoog-tekst">{{ $t('account.page.passkey.name.'.($new ? 'intro_new' : 'intro')) }}</p>
    </div>
    @if ($new)
        <div class="melding accountmelding" role="status"><span class="bol goed" aria-hidden="true"></span><span class="melding-tekst">{{ $t('account.page.passkey.name.made') }}</span></div>
    @endif
    <form method="post" action="{{ $dialog['url'] }}" class="accountdialoog-formulier">
        @csrf
        @method('PUT')
        <div class="velden">
            @include($field, ['name' => 'name', 'label' => $t('account.page.passkey.name.label'), 'hint' => $t('account.page.passkey.name.hint'), 'value' => $dialog['name'], 'required' => true, 'attributes' => 'maxlength="'.\Made\CmsPackage\Access\Actions\TidyPasskeyName::MAX_LENGTH.'" autofocus'])
        </div>
        <div class="knoppen">
            <button type="submit" class="knop">{{ $t('account.page.passkey.name.'.($new ? 'submit_new' : 'submit')) }}</button>
            @unless ($new)
                <a class="tekstlink" href="{{ $dialog['closeUrl'] }}">{{ $t('account.page.passkey.name.cancel') }}</a>
            @endunless
        </div>
    </form>
</dialog>
