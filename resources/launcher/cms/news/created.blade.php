@extends('made-cms-package-launcher::cms.layout', ['title' => $t('news.new.title')])

{{-- Klaar (design 5.5, dark 6.5): once, right after the steps created the article. --}}
@php
    $check = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12l5 5L20 7"/></svg>';
@endphp

@section('content')
    <div class="smalkolom">
        @include('made-cms-package-launcher::cms.pages.partials.trail', ['here' => $t('news.new.title')])

        <section class="welkom">
            <span class="aangemaakt"><span class="vink" aria-hidden="true">{!! $check !!}</span>{{ $t('news.created.eyebrow') }}</span>
            <h1 id="made-cms-titel">{{ $t('news.created.heading') }}</h1>
            <p class="intro">{{ $text }}</p>
        </section>

        @if ($missing !== null)
            <div class="melding let" role="status">
                <span class="bol let" aria-hidden="true"></span>
                <span class="melding-tekst"><strong>{{ $missing['title'] }}</strong> {{ $missing['text'] }}</span>
            </div>
        @endif

        <div class="nadrukvak">
            <p class="nadrukvak-kop">{{ $t('news.created.tip.heading') }}</p>
            <p>{{ $tip }}</p>
        </div>

        <div class="knoppen">
            <a class="knop" href="{{ $editUrl }}">{{ $t('news.created.write') }}</a>
            <a class="knop stil" href="{{ $showUrl }}">{{ $t('news.created.open') }}</a>
            <a class="tekstlink" href="{{ $laterUrl }}">{{ $t('news.created.later') }}</a>
        </div>
    </div>
@endsection
