<div class="balk" role="region" aria-label="{{ $t('bar.label') }}" tabindex="-1">
    <div class="balk-links">
        <svg class="balk-merk" viewBox="0 0 120 120" width="28" height="28" aria-hidden="true" focusable="false"><rect width="120" height="120" rx="34" fill="#f3f1e8"/><path d="M45 92 L75 28" fill="none" stroke="#be8a1c" stroke-width="21" stroke-linecap="round"/></svg>
        <span class="balk-site">{{ $site }}</span>
        <span class="balk-slash" aria-hidden="true">/</span>
        <span class="balk-pagina">{{ $page }}</span>
    </div>
    <div class="balk-rechts">
        @if ($edit ?? null)<a class="balk-link" href="{{ $edit }}" data-edit{{ $editor === null ? ' hidden' : '' }}>{{ $t('bar.edit') }}</a>@endif
        <a class="balk-link" href="{{ $endpoints['start'] }}">{{ $t('bar.start') }}</a>
        {{-- Only the edit bar of a logged-in editor holds who they are and the token; launcher.js fills in the rest. --}}
        @include('made-cms-package-launcher::partials.account-menu', [
            'profile' => $view === 'edit_bar' ? $editor : null,
            'place' => 'site',
            'accountPage' => $endpoints['account'],
            'whatsNew' => $endpoints['whats_new'],
            'logout' => $endpoints['logout'],
            'themeAction' => $endpoints['account_theme'],
            'theme' => $appearance['theme'],
            'token' => $view === 'edit_bar' ? csrf_token() : null,
            'locale' => $locale,
        ])
    </div>
</div>
