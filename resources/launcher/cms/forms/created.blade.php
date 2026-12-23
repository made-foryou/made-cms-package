@extends('made-cms-package-launcher::cms.layout', ['title' => $t('forms.new.title')])

{{-- Klaar (design Formulieren 9.5, dark 10.5): once, right after the steps made the form. --}}
@php
    $check = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12l5 5L20 7"/></svg>';
@endphp

@section('content')
    <div class="smalkolom">
        @include('made-cms-package-launcher::cms.pages.partials.trail', ['here' => $t('forms.new.title')])

        <section class="welkom">
            <span class="aangemaakt"><span class="vink" aria-hidden="true">{!! $check !!}</span>{{ $t('forms.created.eyebrow') }}</span>
            <h1 id="made-cms-titel">{{ $heading }}</h1>
            <p class="intro">{{ $text }}</p>
        </section>

        <div class="knoppen">
            <a class="knop" href="{{ $rowUrl }}">{{ $t('forms.created.back') }}</a>
        </div>
    </div>
@endsection
