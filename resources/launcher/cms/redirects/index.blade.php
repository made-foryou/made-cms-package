@extends('made-cms-package-launcher::cms.layout', ['title' => $screen->label()])

@section('content')
    <section class="welkom kop-met-actie">
        <div class="kop-tekst">
            <span class="eyebrow">{{ $screen->group()->label() }}</span>
            <h1 id="made-cms-titel">{{ $screen->label() }}</h1>
            <p class="intro">{{ $intro }}</p>
        </div>
        <a class="knop stil" href="{{ $newUrl }}">{{ $t('redirects.screen.new') }}</a>
    </section>

    {{-- A plain form: a filter changes the lists and keeps nothing else open. --}}
    <div class="metastand">
        <form class="paginafilters" method="get" action="{{ $screenUrl }}" role="group" aria-label="{{ $t('redirects.screen.filters_label') }}">
            @foreach ($filters as $item)
                <button type="submit" class="filter" name="filter" value="{{ $item['value'] }}" aria-pressed="{{ $item['pressed'] ? 'true' : 'false' }}">@if ($item['dot'] !== null)<span class="filter-bol {{ $item['dot'] }}" aria-hidden="true"></span>@endif{{ $item['label'] }}</button>
            @endforeach
            @if ($noRedirects)
                <span class="filter stil">{{ $t('redirects.screen.filters.none') }}</span>
            @endif
        </form>
    </div>

    <div class="kolommen redirectkolommen">
        <div class="redirectlijsten">
            @if ($showDoors)
                @include('made-cms-package-launcher::cms.redirects.partials.doors')
            @endif
            @include('made-cms-package-launcher::cms.redirects.partials.redirects')
        </div>

        @include('made-cms-package-launcher::cms.redirects.partials.panel-'.$panel['kind'])
    </div>
@endsection
