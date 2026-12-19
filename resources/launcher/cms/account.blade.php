{{--
    The page Je account (design 5.1): the name, the address, how the editor logs in, the theme and logging out. The name
    saves in a card of its own (the partial card-foot); the theme posts the form the account menu uses too, and with a
    script account.js shows it at once, here and in the menu. The address, the password and two factor open their window
    (?venster=) in their card, after the window that asks the editor to confirm it is them when needed. While the old
    address can still undo the last change, the address says until when it stays (design 5.13).
--}}
@extends('made-cms-package-launcher::cms.layout', ['title' => $t('account.page.title')])

@section('content')
    <section class="welkom">
        <span class="eyebrow">{{ $t('account.page.eyebrow') }}</span>
        <h1 id="made-cms-titel">{{ $heading }}</h1>
        <p class="intro">{{ $intro }}</p>
    </section>

    <section class="kaart" id="made-cms-naam" aria-labelledby="made-cms-naam-kop">
        <div class="sectiekop">
            <h2 id="made-cms-naam-kop">{{ $t('account.page.name.heading') }}</h2>
            <span class="sectienoot">{{ $t('account.page.name.caption') }}</span>
        </div>
        <form class="formulier" method="post" action="{{ $name['url'] }}" data-unsaved>
            @csrf
            @method('PUT')
            <div class="velden">
                @include('made-cms-package-launcher::cms.pages.partials.field', ['name' => 'name', 'label' => $t('account.page.name.label'), 'value' => $name['value'], 'required' => true, 'attributes' => 'maxlength="'.\Made\CmsPackage\Access\Data\EditorRename::MAX_LENGTH.'"'])
            </div>
            @include('made-cms-package-launcher::cms.partials.card-foot', ['foot' => [
                'save' => $t('account.page.name.save'),
                'unsaved' => $t('account.page.name.unsaved'),
                'refused' => $errors->has('name'),
                'saved' => $name['saved'] ? $t('account.page.name.saved') : null,
                'savedText' => null,
                'waiting' => null,
                'disabled' => false,
            ]])
        </form>
    </section>

    <section class="kaart" id="made-cms-e-mailadres" aria-labelledby="made-cms-email-kop">
        <div class="sectiekop">
            <h2 id="made-cms-email-kop">{{ $t('account.page.email.heading') }}</h2>
            <span class="sectienoot">{{ $t('account.page.email.caption') }}</span>
        </div>
        <div class="accountadres-rij">
            <p class="accountadres">{{ $email['address'] }}</p>
            @if ($email['url'] !== null)
                <a class="knop stil accountadres-knop" href="{{ $email['url'] }}">{{ $t('account.page.email.change') }}</a>
            @else
                <button type="button" class="knop stil accountadres-knop" disabled>{{ $t('account.page.email.change') }}</button>
            @endif
        </div>
        @if ($email['locked'] !== null)
            <div class="melding let accountadres-melding"><span class="bol let" aria-hidden="true"></span><span class="melding-tekst"><strong>{{ $t('account.page.email.locked_title') }}</strong> {{ $email['locked'] }}</span></div>
        @else
            <p class="accountadres-uitleg">{{ $t('account.page.email.hint') }}</p>
        @endif
        @if ($dialog !== null && $dialog['card'] === 'email')
            @include('made-cms-package-launcher::cms.account.'.$dialog['kind'])
        @endif
    </section>

    <section class="kaart" id="made-cms-inloggen" aria-labelledby="made-cms-inloggen-kop">
        <div class="sectiekop">
            <h2 id="made-cms-inloggen-kop">{{ $t('account.page.login.heading') }}</h2>
            <span class="sectienoot">{{ $t('account.page.login.caption') }}</span>
        </div>
        @if ($loginNotice !== null)
            <div class="melding accountmelding" role="status"><span class="bol goed" aria-hidden="true"></span><span class="melding-tekst">{{ $loginNotice }}</span></div>
        @endif
        <ul class="inlogrijen">
            <li class="inlogrij met-knop">
                <span class="inlogrij-naam">{{ $t('account.page.login.password.label') }}</span>
                <span class="inlogrij-uitleg">{{ $password['text'] }}</span>
                <a class="knop stil inlogrij-knop" href="{{ $password['url'] }}">{{ $password['action'] }}</a>
            </li>
            <li class="inlogrij met-knop">
                <span class="inlogrij-naam">{{ $t('account.page.login.two_factor.label') }}<span @class(['pil', 'aan' => $twoFactor['on']])>{{ $t('account.page.login.two_factor.'.($twoFactor['on'] ? 'on_pill' : 'off_pill')) }}</span></span>
                <span class="inlogrij-uitleg">{{ $twoFactor['text'] }}</span>
                <a class="knop stil inlogrij-knop" href="{{ $twoFactor['url'] }}">{{ $twoFactor['action'] }}</a>
            </li>
            <li class="inlogrij met-knop">
                <span class="inlogrij-naam">{{ $t('account.page.login.passkeys.label') }}<span @class(['pil', 'aan' => $passkeys['on']])>{{ $t('account.page.login.passkeys.'.($passkeys['on'] ? 'on_pill' : 'off_pill')) }}</span></span>
                <span class="inlogrij-uitleg">{{ $passkeys['text'] }}</span>
                @if ($passkeys['url'] !== null)
                    <a class="knop stil inlogrij-knop" href="{{ $passkeys['url'] }}">{{ $passkeys['action'] }}</a>
                @endif
                @if ($passkeys['list'] !== [])
                    <ul class="passkeylijst" aria-label="{{ $t('account.page.login.passkeys.list') }}">
                        @foreach ($passkeys['list'] as $passkey)
                            <li class="passkey">
                                <span class="passkey-tekst">
                                    <span class="passkey-naam">{{ $passkey['name'] }}@if ($passkey['fresh'])<span class="pil aan">{{ $t('account.page.login.passkeys.new') }}</span>@endif</span>
                                    <span class="passkey-meta">{{ $passkey['meta'] }}</span>
                                </span>
                                <a class="passkey-link" href="{{ $passkey['renameUrl'] }}" aria-label="{{ $passkey['renameLabel'] }}">{{ $t('account.page.login.passkeys.rename') }}</a>
                                <a class="passkey-link" href="{{ $passkey['removeUrl'] }}" aria-label="{{ $passkey['removeLabel'] }}">{{ $t('account.page.login.passkeys.remove') }}</a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </li>
        </ul>
        @if ($dialog !== null && $dialog['card'] === 'login')
            @include('made-cms-package-launcher::cms.account.'.$dialog['kind'])
        @endif
    </section>

    <section class="kaart" aria-labelledby="made-cms-thema-kop">
        <div class="sectiekop">
            <h2 id="made-cms-thema-kop">{{ $t('account.theme.title') }}</h2>
            <span class="sectienoot">{{ $t('account.page.theme.caption') }}</span>
        </div>
        <form class="themakaart" method="post" action="{{ $themeUrl }}" data-account-theme>
            @csrf
            @method('PUT')
            <div class="segmenten" role="group" aria-labelledby="made-cms-thema-kop">
                @foreach ($themes as $theme)
                    <button type="submit" class="segment" name="theme" value="{{ $theme['value'] }}" aria-pressed="{{ $theme['pressed'] ? 'true' : 'false' }}" data-appearance="{{ $theme['appearance'] }}">{{ $theme['label'] }}</button>
                @endforeach
            </div>
        </form>
        <p class="themakaart-uitleg">{{ $t('account.page.theme.hint') }}</p>
    </section>

    <div class="accountvoet">
        <p class="accountvoet-noot">{{ $confirmNote }}</p>
        <form method="post" action="{{ $logoutUrl }}">
            @csrf
            <button type="submit" class="tekstlink">{{ $t('account.logout') }}</button>
        </form>
    </div>
@endsection
