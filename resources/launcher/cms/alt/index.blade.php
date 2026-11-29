@extends('made-cms-package-launcher::cms.layout', ['title' => $screen->label()])

@section('content')
    <section class="welkom">
        <div class="kop-tekst">
            <span class="eyebrow">{{ $screen->group()->label() }}</span>
            <h1 id="made-cms-titel">{{ $screen->label() }}</h1>
            <p class="intro">{{ $intro }}</p>
        </div>
    </section>

    @if ($filters !== [])
        {{-- A plain form: a filter is the round, which opens at its first image. --}}
        <div class="metastand altstand">
            <form class="paginafilters" method="get" action="{{ $screenUrl }}" role="group" aria-label="{{ $t('alt.filters_label') }}">
                @foreach ($filters as $item)
                    <button type="submit" class="filter" name="filter" value="{{ $item['value'] }}" aria-pressed="{{ $item['pressed'] ? 'true' : 'false' }}" data-filter="{{ $item['value'] }}">@if ($item['dot'] !== null)<span class="filter-bol {{ $item['dot'] }}" aria-hidden="true"></span>@endif{{ $item['label'] }}</button>
                @endforeach
            </form>
            @if ($panel !== null && $panel['progress'])
                @include('made-cms-package-launcher::cms.partials.round-progress', ['place' => $panel['place']])
            @endif
        </div>
    @endif

    @if ($panel !== null)
        <div class="altkolommen">
            @include('made-cms-package-launcher::cms.alt.partials.image', ['panel' => $panel])
            @include('made-cms-package-launcher::cms.alt.partials.panel', ['panel' => $panel, 'saved' => $saved])
        </div>
        @if ($next !== null)
            @include('made-cms-package-launcher::cms.alt.partials.next', ['next' => $next])
        @endif
    @elseif ($finished !== null)
        @include('made-cms-package-launcher::cms.alt.partials.finished', ['finished' => $finished, 'saved' => $saved])
    @endif
@endsection
