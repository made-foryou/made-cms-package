@extends('made-cms-package-launcher::cms.layout', ['title' => $screenName])

@section('content')
    <section class="welkom">
        <span class="eyebrow">{{ $screen->group()->label() }}</span>
        <h1 id="made-cms-titel">{{ $screenName }}</h1>
        <p class="intro">{{ $t('links.screen.intro') }}</p>
    </section>

    @if ($empty)
        <div class="redirectleeg">
            <strong>{{ $t('links.screen.empty_title') }}</strong>
            <span>{{ $t('links.screen.empty') }}</span>
        </div>
    @else
        <div class="metastand linkstand">
            {{-- A plain form: a filter changes the list and keeps the view, nothing else. --}}
            <form class="paginafilters" method="get" action="{{ $screenUrl }}" role="group" aria-label="{{ $t('links.screen.filters_label') }}">
                @if ($view !== 'destinations')
                    <input type="hidden" name="view" value="{{ $view }}">
                @endif
                @foreach ($filters as $item)
                    <button type="submit" class="filter" name="filter" value="{{ $item['value'] }}" aria-pressed="{{ $item['pressed'] ? 'true' : 'false' }}">@if ($item['dot'] !== null)<span class="filter-bol {{ $item['dot'] }}" aria-hidden="true"></span>@endif{{ $item['label'] }}</button>
                @endforeach
            </form>
            <div class="linkstand-rechts">
                <nav class="linkweergave" aria-label="{{ $t('links.screen.views_label') }}">
                    @foreach ($views as $item)
                        <a class="linkweergave-keuze" href="{{ $item['url'] }}"@if ($item['current']) aria-current="true"@endif>{{ $item['label'] }}</a>
                    @endforeach
                </nav>
                @include('made-cms-package-launcher::cms.links.partials.check')
            </div>
        </div>

        @if ($round !== null)
            <div class="melding linkronde" role="status">
                <span class="bol goed" aria-hidden="true"></span>
                <span class="melding-tekst">{{ $round }}</span>
            </div>
        @endif

        @if ($view === 'pages')
            @include('made-cms-package-launcher::cms.links.partials.pages')
        @else
            <div class="kolommen">
                @include('made-cms-package-launcher::cms.links.partials.destinations')
                @if ($panel !== null)
                    @include('made-cms-package-launcher::cms.links.partials.panel')
                @endif
            </div>
        @endif
    @endif
@endsection
