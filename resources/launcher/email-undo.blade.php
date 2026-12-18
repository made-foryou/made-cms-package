@php
    $t = fn (string $key, array $replace = []): string => trans_choice('made-cms-package::launcher.email_undo.'.$key, $hours, ['hours' => $hours, ...$replace], $locale);
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" data-theme="{{ $appearance['theme'] }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="color-scheme" content="{{ $appearance['scheme'] }}">
<meta name="theme-color" content="{{ $appearance['colors']['light'] }}" media="(prefers-color-scheme: light)">
<meta name="theme-color" content="{{ $appearance['colors']['dark'] }}" media="(prefers-color-scheme: dark)">
<title>{{ $t('title', ['site' => $site]) }}</title>
</head>
<body>
<made-cms-launcher lang="{{ $locale }}" data-made-cms-theme="{{ $appearance['theme'] }}" data-view="page" data-font-heading="{{ $fonts['heading'] }}" data-font-text="{{ $fonts['text'] }}"><template shadowrootmode="open" shadowrootclonable>
<link rel="stylesheet" href="{{ $stylesheet }}"@if ($nonce) nonce="{{ $nonce }}"@endif>
<link rel="stylesheet" href="{{ $darkStylesheet }}" data-theme-dark media="{{ $appearance['dark'] }}"@if ($nonce) nonce="{{ $nonce }}"@endif>
<main class="pagina">
    <div class="pagina-inhoud">
        @include('made-cms-package-launcher::partials.head')
        <div class="stap">
            <div class="tekst">
                <h1>{{ $t($state.'.heading') }}</h1>
                <p>{{ $t($state.'.intro', ['old' => (string) $old, 'new' => (string) $new]) }}</p>
            </div>
            @if ($state === 'confirm')
                <form method="post" action="{{ $action }}">
                    <input type="hidden" name="_token" value="{{ csrf_token() }}">
                    <button type="submit" class="knop">{{ $t('confirm.submit') }}</button>
                </form>
            @else
                <a class="knop" href="{{ $login }}">{{ $t('login') }}</a>
            @endif
            <p class="klein">{{ $t($state.'.note') }}</p>
        </div>
        <p class="voet">{{ $t('footer', ['site' => $site]) }}</p>
    </div>
</main>
</template></made-cms-launcher>
<script type="module" src="{{ $script }}"@if ($nonce) nonce="{{ $nonce }}"@endif></script>
</body>
</html>
