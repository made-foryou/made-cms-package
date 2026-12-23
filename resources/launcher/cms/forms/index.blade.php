@extends('made-cms-package-launcher::cms.layout', ['title' => $t('forms.screen.title')])

@section('content')
    {{-- No eyebrow: the group of this screen has the same name as the screen. --}}
    <section class="welkom kop-met-actie">
        <div class="kop-tekst">
            <h1 id="made-cms-titel">{{ $t('forms.screen.title') }}</h1>
            <p class="intro">{{ $t('forms.screen.intro') }}</p>
        </div>
        @if ($cards !== [])
            <div class="kop-regel">
                <a class="knop" href="{{ $createUrl }}">{{ $t('forms.new.title') }}</a>
            </div>
        @endif
    </section>

    @if ($cards === [])
        <section class="blok" aria-labelledby="made-cms-geen-formulieren">
            <div class="sectiekop">
                <h2 id="made-cms-geen-formulieren">{{ $t('forms.screen.empty.heading') }}</h2>
            </div>
            <p class="leeg">{{ $t('forms.screen.empty.what') }}</p>
            <p class="knoppen">
                <a class="knop" href="{{ $createUrl }}">{{ $t('forms.new.title') }}</a>
            </p>
        </section>
    @else
        @if ($mailStays)
            <section class="blok" aria-label="{{ $t('forms.screen.mail_stays.heading') }}">
                <p class="bericht fout"><strong>{{ $t('forms.screen.mail_stays.heading') }}</strong> {{ $t('forms.screen.mail_stays.text') }}</p>
            </section>
        @endif

        @include('made-cms-package-launcher::cms.partials.state-cards', ['label' => $t('forms.screen.cards.label')])

        {{-- The groups fold without a script; pages.js remembers what an editor closed. --}}
        <section class="blok" aria-label="{{ $t('forms.screen.list') }}" data-pages data-config="{}">
            @foreach ($groups as $group)
                <section class="menublok" id="{{ $group['id'] }}" aria-labelledby="{{ $group['id'] }}-naam" data-block="{{ $group['key'] }}">
                    <details class="menublok-klap" open data-block-toggle>
                        <summary class="menublok-kop">
                            <svg class="menublok-pijl" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M9 6l6 6-6 6"/></svg>
                            <span class="menublok-naam" id="{{ $group['id'] }}-naam">{{ $group['name'] }}</span>
                            <span class="menublok-aantal">{{ $group['count'] }}<span class="sr-only"> {{ $group['noun'] }}</span></span>
                        </summary>
                        <div class="menublok-balk">
                            <p class="menublok-hint">{{ $group['hint'] }}</p>
                        </div>
                        @if ($group['rows'] === [])
                            <p class="leeg">{{ $group['empty'] }}</p>
                        @else
                            <ul class="boom">
                                @foreach ($group['rows'] as $row)
                                    @include('made-cms-package-launcher::cms.forms.partials.row')
                                @endforeach
                            </ul>
                        @endif
                    </details>
                </section>
            @endforeach
            <p class="formulieren-voet">{{ $footer }}</p>
        </section>
    @endif
@endsection

@push('scripts')
    @if ($cards !== [])
        <script type="module" src="{{ $foldScript }}"@if ($nonce) nonce="{{ $nonce }}"@endif></script>
    @endif
@endpush
