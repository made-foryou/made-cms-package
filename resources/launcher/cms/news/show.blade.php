@extends('made-cms-package-launcher::cms.layout', ['title' => $article['title']])

{{--
    One article (Nieuws 3.1–3.3, dark 4.1–4.3): the cards of the screen of a page in the words of an article ($words,
    CardWords), with the article in short beside them. Its text is written on the site, in the edit shell.
--}}
@php
    $external = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M7 17L17 7"/><path d="M9 7h8v8"/></svg>';
@endphp

@section('content')
    <section class="welkom kop-met-actie">
        <div class="kop-tekst">
            @include('made-cms-package-launcher::cms.pages.partials.trail', ['here' => $article['title']])
            <h1 id="made-cms-titel">{{ $article['title'] }}</h1>
            <div class="kop-regel">
                <span @class(['status', 'live' => $article['state'] === 'live', 'gepland' => $article['state'] === 'planned'])>{{ $article['stateLabel'] }}</span>
                @if ($address !== null && $article['live'] && $viewUrl !== null)
                    <a class="adres" href="{{ $viewUrl }}" target="_blank" rel="noopener">{{ $address }}</a>
                @elseif ($address !== null)
                    <span class="adres">{{ $address }}</span>
                @endif
                @if ($article['live'] && $viewUrl !== null)
                    <a class="tekstlink klein met-icoon" href="{{ $viewUrl }}" target="_blank" rel="noopener">{{ $words->text('view') }}{!! $external !!}</a>
                @endif
            </div>
        </div>
        <div class="kop-acties">
            <div class="knoppen">
                <form method="post" action="{{ $duplicateUrl }}">
                    @csrf
                    <button type="submit" class="knop stil">{{ $words->text('duplicate') }}</button>
                </form>
                <a class="knop" href="{{ $editUrl }}">{{ $words->text('edit') }}</a>
            </div>
            @error('duplicate')
                <p class="veld-fout" role="alert">{{ $message }}</p>
            @enderror
        </div>
    </section>

    <div class="kolommen paginakolommen">
        <div class="kaarten">
            @include('made-cms-package-launcher::cms.pages.partials.attention')

            @include('made-cms-package-launcher::cms.news.partials.publish')

            @include('made-cms-package-launcher::cms.news.partials.basics')

            @include('made-cms-package-launcher::cms.news.partials.listing')

            @include('made-cms-package-launcher::cms.pages.partials.strips')

            @include('made-cms-package-launcher::cms.pages.partials.google')

            @include('made-cms-package-launcher::cms.pages.partials.share')

            @include('made-cms-package-launcher::cms.pages.partials.versions')

            @include('made-cms-package-launcher::cms.pages.partials.remove', ['hideable' => false])
        </div>

        @include('made-cms-package-launcher::cms.pages.partials.summary')
    </div>

    {{-- The picker and the crop step of the photo fields: dialogs, once, after the cards. --}}
    @include('made-cms-package-launcher::cms.partials.media-picker', ['picker' => $share['photo']['picker']])
    @include('made-cms-package-launcher::cms.partials.crop', ['crop' => $share['photo']['crop']])
@endsection

@push('scripts')
    <script type="module" src="{{ $share['photo']['upload']['script'] }}"@if ($nonce) nonce="{{ $nonce }}"@endif></script>
    <script type="module" src="{{ $share['photo']['crop']['script'] }}"@if ($nonce) nonce="{{ $nonce }}"@endif></script>
    <script type="module" src="{{ $share['photo']['picker']['browser']['script'] }}"@if ($nonce) nonce="{{ $nonce }}"@endif></script>
    <script type="module" src="{{ $share['photo']['script'] }}"@if ($nonce) nonce="{{ $nonce }}"@endif></script>
@endpush
