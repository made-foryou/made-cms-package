<header class="kopbalk">
    <div class="kopbalk-links">
        <span class="menuknop-plek">
            <button type="button" class="menuknop" aria-controls="made-cms-menu" aria-expanded="true" aria-label="{{ $t('cms.menu.close') }}" data-label-open="{{ $t('cms.menu.open') }}" data-label-close="{{ $t('cms.menu.close') }}">
                <span class="lijn" aria-hidden="true"></span>
                <span class="lijn" aria-hidden="true"></span>
                <span class="lijn" aria-hidden="true"></span>
            </button>
            <span class="menuhint" aria-hidden="true">{{ $t('cms.menu.hint') }}</span>
        </span>
        @include('made-cms-package-launcher::partials.productlogo', ['label' => $t('cms.product')])
        <span class="site">
            <span class="sitenaam">{{ $site }}</span>
            <span class="live">{{ $t('cms.live') }}</span>
        </span>
    </div>
    <div class="kopbalk-rechts">
        @if ($whatsNew['news'])
            <a class="nieuwpil" href="{{ $whatsNew['url'] }}" data-whats-new-open data-whats-new-news><span class="nieuwpil-streep" aria-hidden="true"></span>{{ $t('whats_new.menu.label') }}</a>
        @endif
        <a class="tekstlink" href="{{ $home }}">{{ $t('cms.view_site') }}</a>
        @include('made-cms-package-launcher::partials.account-menu', [
            'profile' => $editor,
            'place' => 'shell',
            'accountPage' => $account['url'],
            'whatsNew' => $whatsNew['url'],
            'logout' => $logoutUrl,
            'themeAction' => $themeUrl,
            'theme' => $appearance['theme'],
            'token' => csrf_token(),
            'locale' => $locale,
        ])
    </div>
</header>
