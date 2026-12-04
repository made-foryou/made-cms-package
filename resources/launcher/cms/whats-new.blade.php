@extends('made-cms-package-launcher::cms.layout', ['title' => $t('whats_new.title')])

@section('content')
    <section class="nieuwkop">
        <div class="nieuwkop-tekst">
            <span class="eyebrow">{{ $t('whats_new.eyebrow') }}</span>
            <h1 id="made-cms-titel">{{ $t('whats_new.title') }}</h1>
            <p class="intro">{{ $t('whats_new.intro') }}</p>
        </div>
        @if ($version !== null)
            <div class="jouwversie">
                <span class="eyebrow">{{ $t('whats_new.your_version') }}</span>
                <span class="jouwversie-nummer">{{ $version }}</span>
                @if ($updated !== null)
                    <span class="jouwversie-datum">{{ $t('whats_new.updated', ['date' => $updated]) }}</span>
                @endif
            </div>
        @endif
    </section>

    <div class="nieuwlijst">
        @if ($cards === [])
            <p class="nieuw-leeg">{{ $t('whats_new.empty') }}</p>
        @else
            <h2 class="nieuw-alle">{{ $t('whats_new.all_versions') }}</h2>
            @include('made-cms-package-launcher::cms.partials.releases', ['cards' => $cards, 'form' => 'pagina'])
            @push('scripts')
                <script type="module" src="{{ $foldScript }}"@if ($nonce) nonce="{{ $nonce }}"@endif></script>
            @endpush
        @endif
        @if ($helpUrl !== null)
            <p class="nieuw-hulp">{{ $t('whats_new.help') }} <a href="{{ $helpUrl }}">{{ $t('whats_new.help_link') }}</a></p>
        @endif
    </div>
@endsection
