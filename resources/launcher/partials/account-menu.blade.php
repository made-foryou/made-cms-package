{{--
    The account menu (design 1.6, 3.3 and 19.8c): one piece of markup in the header of the shell, in the bar of the edit
    shell and in the edit bar on the site. A details element, so it opens and Uitloggen posts without a script, and the
    browser says whether the summary is expanded; account.js makes it a menu button (aria-expanded, the arrow keys,
    Escape, a click beside it). The heading is only to read, the items are menuitems. The theme is a form of three
    menuitemradios that posts without a script; account.js chooses with fetch and applies the look of the button
    (data-appearance, Http\Launcher\Appearance) at once, and the menu stays open. Je account leads to its page, from the
    edit shell and the site in a new tab, so the page an editor works on stays. Wat is er nieuw leads to the page, in
    the edit shell it opens the panel (whats-new.js); without a version it is left out, and on the site it waits hidden,
    because the launcher fills in the editor after a login on the page (the slots, the labels with :name and :number).

    $profile      Visitor::profile(), null on the site before a login
    $place        shell, edit or site
    $accountPage  the address of the page Je account
    $whatsNew     the address of the page of Wat is er nieuw
    $logout       the address of the logout
    $themeAction  the address that stores the theme
    $theme        the theme the page shows (Appearance), which the profile of an editor holds too
    $token        the csrf token, null when the launcher fills it in
    $locale
--}}
@php
    $text = fn (string $key, array $replace = []): string => (string) __('made-cms-package::'.$key, $replace, $locale);
    $version = $profile['version'] ?? null;
    $chosen = $profile['theme'] ?? $theme;
@endphp
<details class="account account-{{ $place }}" data-account>
    <summary class="avatarknop" aria-haspopup="menu" aria-controls="made-cms-account" aria-label="{{ $profile === null ? '' : $text('account.menu.label', ['name' => $profile['first_name'] ?? $profile['initial']]) }}"@if ($place === 'site') data-label="{{ $text('account.menu.label') }}"@endif data-account-toggle>
        <span class="avatar" aria-hidden="true" data-slot="account-initial">{{ $profile['initial'] ?? '' }}</span>
        @if ($place === 'shell')
            <span class="wie-tekst" aria-hidden="true">
                <span class="wie-naam">{{ $profile['first_name'] ?? $profile['initial'] ?? '' }}</span>
                <span class="wie-rol">{{ $profile['roles'] ?? '' }}</span>
            </span>
        @endif
    </summary>
    <div class="accountmenu" id="made-cms-account">
        <div class="accountmenu-kopje" id="made-cms-account-kopje">
            <span class="avatar" aria-hidden="true" data-slot="account-initial">{{ $profile['initial'] ?? '' }}</span>
            <span class="accountmenu-wie">
                <span class="accountmenu-naam" data-slot="account-name">{{ $profile['name'] ?? $profile['email'] ?? '' }}</span>
                <span class="klein"><span data-slot="account-roles">{{ $profile['roles'] ?? '' }}</span> · <span data-slot="account-email">{{ $profile['email'] ?? '' }}</span></span>
            </span>
        </div>
        <div class="accountmenu-items" role="menu" aria-label="{{ $text('account.menu.title') }}" aria-describedby="made-cms-account-kopje">
            <form class="accountmenu-thema" method="post" action="{{ $themeAction }}" role="none" data-account-theme>
                @if ($token !== null)<input type="hidden" name="_token" value="{{ $token }}">@endif
                <input type="hidden" name="_method" value="PUT">
                <span class="accountmenu-eyebrow" aria-hidden="true">{{ $text('account.theme.title') }}</span>
                <div class="themakeuzes" role="group" aria-label="{{ $text('account.theme.title') }}" aria-describedby="made-cms-account-thema">
                    @foreach (\Made\CmsPackage\Access\Enums\Theme::cases() as $option)
                        <button type="submit" class="themaknop" name="theme" value="{{ $option->value }}" role="menuitemradio" aria-checked="{{ $chosen === $option->value ? 'true' : 'false' }}" data-appearance="{{ json_encode(\Made\CmsPackage\Http\Launcher\Appearance::of($option), JSON_THROW_ON_ERROR) }}">{{ $text('account.theme.options.'.$option->value) }}</button>
                    @endforeach
                </div>
                <span class="klein" id="made-cms-account-thema" aria-hidden="true">{{ $text('account.theme.hint') }}</span>
            </form>
            <a class="menuitem" role="menuitem" href="{{ $accountPage }}"@if ($place !== 'shell') target="_blank" rel="noopener"@endif data-account-page>{{ $text('account.menu.account') }}<span class="pijl" aria-hidden="true"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M9 6l6 6-6 6"/></svg></span></a>
            @if ($version !== null || $place === 'site')
                <a class="menuitem" role="menuitem" href="{{ $whatsNew }}"@if ($place === 'edit') data-whats-new-open target="_blank" rel="noopener"@endif data-account-whats-new{{ $version === null ? ' hidden' : '' }}>{{ $text('whats_new.menu.label') }} <span class="klein" data-slot="account-version"@if ($place === 'site') data-label="{{ $text('account.whats_new_version') }}"@endif>{{ $version === null ? '' : $text('account.whats_new_version', ['number' => $version]) }}</span></a>
            @endif
            <form class="uitloggen" method="post" action="{{ $logout }}" role="none" data-account-logout>
                @if ($token !== null)<input type="hidden" name="_token" value="{{ $token }}">@endif
                <button type="submit" class="menuitem" role="menuitem">{{ $text('account.logout') }} <span class="klein">{{ $text('account.logout_hint') }}</span></button>
            </form>
        </div>
    </div>
</details>
