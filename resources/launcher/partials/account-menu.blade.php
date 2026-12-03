{{--
    The account menu (design 1.6, 3.3 and 19.8c): one piece of markup in the header of the shell, in the bar of the edit
    shell and in the edit bar on the site. A details element, so it opens and Uitloggen posts without a script;
    account.js makes it a menu button (the arrow keys, Escape, a click beside it). The heading is only to read, the items
    are menuitems. Wat is er nieuw leads to the page, in the edit shell it opens the panel (whats-new.js); without a
    version it is left out, and on the site it waits hidden, because the launcher fills in the editor after a login on
    the page (the slots, the labels with :name and :number).

    $profile   Visitor::profile(), null on the site before a login
    $place     shell, edit or site
    $whatsNew  the address of the page of Wat is er nieuw
    $logout    the address of the logout
    $token     the csrf token, null when the launcher fills it in
    $locale
--}}
@php
    $text = fn (string $key, array $replace = []): string => (string) __('made-cms-package::'.$key, $replace, $locale);
    $version = $profile['version'] ?? null;
    $details = $profile === null ? '' : implode(' · ', array_filter([$profile['roles'], $profile['email']], fn (string $part): bool => $part !== ''));
@endphp
<details class="account account-{{ $place }}" data-account>
    <summary class="avatarknop" aria-haspopup="menu" aria-expanded="false" aria-controls="made-cms-account" aria-label="{{ $profile === null ? '' : $text('account.menu.label', ['name' => $profile['first_name'] ?? $profile['initial']]) }}"@if ($place === 'site') data-label="{{ $text('account.menu.label') }}"@endif data-account-toggle>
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
                <span class="klein" data-slot="account-details">{{ $details }}</span>
            </span>
        </div>
        <div class="accountmenu-items" role="menu" aria-label="{{ $text('account.menu.title') }}" aria-describedby="made-cms-account-kopje">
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
