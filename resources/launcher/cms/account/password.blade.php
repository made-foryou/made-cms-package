{{--
    Wachtwoord instellen or wijzigen (design 5.4), once the editor confirmed it is them. The requirements are the
    server's (CheckPassword): after a refusal each says whether the password met it; until then they only list. The
    hidden address lets a password manager store the new password with it. A password that is set can go from here.
--}}
@php
    $mark = [
        true => '<svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12l5 5L20 7"/></svg>',
        false => '<svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg>',
    ];
@endphp
<dialog class="weghaaldialoog accountdialoog" id="made-cms-account-dialoog" aria-labelledby="made-cms-account-dialoog-kop" data-dialog data-close="{{ $dialog['closeUrl'] }}" open>
    <div class="weghaaldialoog-kop">
        <h2 id="made-cms-account-dialoog-kop">{{ $dialog['title'] }}</h2>
        <p class="weghaaldialoog-tekst">{{ $t('account.page.password.intro') }}</p>
    </div>
    <form method="post" action="{{ $dialog['url'] }}" class="accountdialoog-formulier">
        @csrf
        @method('PUT')
        <input type="email" value="{{ $dialog['email'] }}" autocomplete="username" hidden>
        <div class="velden">
            @include('made-cms-package-launcher::cms.pages.partials.field', ['name' => 'password', 'inputType' => 'password', 'autocomplete' => 'new-password', 'label' => $t('account.page.password.field'), 'value' => '', 'required' => true, 'attributes' => 'minlength="'.$dialog['minimum'].'" autofocus'])
        </div>
        <ul class="eisen" aria-label="{{ $t('account.page.password.requirements_label') }}">
            @foreach ($dialog['requirements'] as $requirement)
                <li @class(['eis', 'ok' => $requirement['met'] === true, 'mis' => $requirement['met'] === false]) data-requirement="{{ $requirement['key'] }}">
                    <span class="bol" aria-hidden="true">{!! $requirement['met'] === null ? '' : $mark[$requirement['met']] !!}</span>
                    <span>{{ $requirement['label'] }}@if ($requirement['met'] !== null)<span class="sr-only">: {{ $t('account.page.password.'.($requirement['met'] ? 'met' : 'missed')) }}</span>@endif</span>
                </li>
            @endforeach
        </ul>
        <p class="accountdialoog-noot">{{ $t('account.page.password.no_rules') }}</p>
        <ul class="gevolgen">
            <li><span class="bol let" aria-hidden="true"></span><span>{{ $t('account.page.password.devices') }}</span></li>
        </ul>
        <div class="knoppen">
            <button type="submit" class="knop">{{ $dialog['title'] }}</button>
            <a class="tekstlink" href="{{ $dialog['closeUrl'] }}">{{ $t('account.page.password.cancel') }}</a>
            @if ($dialog['removeUrl'] !== null)
                <a class="tekstlink alarm accountdialoog-weg" href="{{ $dialog['removeUrl'] }}">{{ $t('account.page.password.remove') }}</a>
            @endif
        </div>
    </form>
</dialog>
