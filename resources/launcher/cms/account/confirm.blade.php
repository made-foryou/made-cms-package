{{--
    Bevestigen (design 5.2 and 5.3): before a sensitive window the editor shows it is them, with the password (and the
    code from the app when two factor is on) or with a code by mail. The server chose the step; the hidden form sends a
    code from the other steps. Every step names the window it leads on to (voor).
--}}
@php
    $field = 'made-cms-package-launcher::cms.pages.partials.field';
@endphp
<dialog class="weghaaldialoog accountdialoog" id="made-cms-account-dialoog" aria-labelledby="made-cms-account-dialoog-kop" data-dialog data-close="{{ $dialog['closeUrl'] }}" open>
    <div class="weghaaldialoog-kop">
        <span class="weghaaldialoog-stap">{{ $t('account.page.confirm.label') }}</span>
        <h2 id="made-cms-account-dialoog-kop">{{ $t('account.page.confirm.heading') }}</h2>
        @if ($dialog['intro'] !== '')
            <p class="weghaaldialoog-tekst">{{ $dialog['intro'] }}</p>
        @endif
        @if ($dialog['step'] === 'code')
            <p class="weghaaldialoog-tekst">{{ $dialog['sent'] }}</p>
        @endif
    </div>
    @if ($dialog['step'] === 'password')
        <form method="post" action="{{ $dialog['passwordUrl'] }}" class="accountdialoog-formulier">
            @csrf
            <input type="hidden" name="voor" value="{{ $dialog['for'] }}">
            @foreach ($dialog['subject'] as $subject => $value)
                <input type="hidden" name="{{ $subject }}" value="{{ $value }}">
            @endforeach
            <input type="email" value="{{ $dialog['email'] }}" autocomplete="username" hidden>
            <div class="velden">
                @include($field, ['name' => 'password', 'inputType' => 'password', 'autocomplete' => 'current-password', 'label' => $t('account.page.confirm.password'), 'value' => '', 'required' => true, 'attributes' => 'autofocus'])
                @if ($dialog['twoFactor'])
                    @include($field, ['name' => 'code', 'autocomplete' => 'one-time-code', 'label' => $t('account.page.confirm.two_factor'), 'hint' => $t('account.page.confirm.two_factor_hint'), 'value' => '', 'required' => true, 'attributes' => 'spellcheck="false"'])
                @endif
            </div>
            <div class="knoppen">
                <button type="submit" class="knop">{{ $t('account.page.confirm.submit') }}</button>
                <button type="submit" class="tekstlink" form="made-cms-code-sturen">{{ $t('account.page.confirm.by_mail') }}</button>
                <a class="tekstlink" href="{{ $dialog['closeUrl'] }}">{{ $t('account.page.confirm.cancel') }}</a>
            </div>
        </form>
    @elseif ($dialog['step'] === 'send')
        <form method="post" action="{{ $dialog['sendUrl'] }}" class="accountdialoog-formulier">
            @csrf
            <input type="hidden" name="voor" value="{{ $dialog['for'] }}">
            @foreach ($dialog['subject'] as $subject => $value)
                <input type="hidden" name="{{ $subject }}" value="{{ $value }}">
            @endforeach
            @error('code')
                <p class="veld-fout" role="alert">{{ $message }}</p>
            @enderror
            <div class="knoppen">
                <button type="submit" class="knop" autofocus>{{ $t('account.page.confirm.send') }}</button>
                <a class="tekstlink" href="{{ $dialog['closeUrl'] }}">{{ $t('account.page.confirm.cancel') }}</a>
            </div>
        </form>
    @else
        <form method="post" action="{{ $dialog['verifyUrl'] }}" class="accountdialoog-formulier">
            @csrf
            <input type="hidden" name="voor" value="{{ $dialog['for'] }}">
            @foreach ($dialog['subject'] as $subject => $value)
                <input type="hidden" name="{{ $subject }}" value="{{ $value }}">
            @endforeach
            <div class="velden">
                @include($field, ['name' => 'code', 'autocomplete' => 'one-time-code', 'label' => $t('account.page.confirm.code'), 'value' => '', 'required' => true, 'attributes' => 'inputmode="numeric" autofocus'])
            </div>
            <div class="knoppen">
                <button type="submit" class="knop">{{ $t('account.page.confirm.submit') }}</button>
                <button type="submit" class="tekstlink" form="made-cms-code-sturen">{{ $t('account.page.confirm.resend') }}</button>
                <a class="tekstlink" href="{{ $dialog['closeUrl'] }}">{{ $t('account.page.confirm.cancel') }}</a>
            </div>
        </form>
    @endif
    @if ($dialog['step'] !== 'send')
        <form id="made-cms-code-sturen" method="post" action="{{ $dialog['sendUrl'] }}" hidden>
            @csrf
            <input type="hidden" name="voor" value="{{ $dialog['for'] }}">
            @foreach ($dialog['subject'] as $subject => $value)
                <input type="hidden" name="{{ $subject }}" value="{{ $value }}">
            @endforeach
        </form>
    @endif
    <p class="accountdialoog-voet">{{ $dialog['foot'] }}</p>
</dialog>
