@extends('made-cms-package-launcher::cms.layout', ['title' => $t('news.new.title')])

{{--
    Nieuw bericht (design 5.1–5.4, dark 6.1–6.4): one form in two steps, the title, the address and the category, then
    the photo and the summary beside a sketch of the article in the list of the site. Without a script both steps show and the form
    works the same; cms.js shows one at a time, share.js follows the photo field and the sketch.
--}}
@php
    $slug = (string) old('slug', '');
    $showSlug = $slug !== '' || $errors->has('slug');
@endphp

@section('content')
    <div class="smalkolom">
        @include('made-cms-package-launcher::cms.pages.partials.trail', ['here' => $t('news.new.title')])

        <form class="formulier" method="post" action="{{ $storeUrl }}" data-wizard>
            @csrf
            <div class="stappen" data-stappen hidden>
                @for ($step = 1; $step <= $steps; $step++)
                    <span @class(['stap', 'actief' => $step === 1]) data-balk="{{ $step }}" aria-hidden="true"></span>
                @endfor
                <span class="stapnoot" data-stapnoot @for ($step = 1; $step <= $steps; $step++) data-tekst-{{ $step }}="{{ $t('news.new.step', ['current' => $step, 'total' => $steps]) }}"@endfor>{{ $t('news.new.step', ['current' => 1, 'total' => $steps]) }}</span>
            </div>

            <fieldset class="stapvak" data-stap="1">
                <legend class="stapkop"><h1 id="made-cms-titel">{{ $t('news.new.name.heading') }}</h1></legend>
                <p class="intro">{{ $t('news.new.name.intro') }}</p>
                @include('made-cms-package-launcher::cms.pages.partials.field', ['name' => 'title', 'label' => $t('news.new.name.label'), 'value' => '', 'placeholder' => $t('news.new.name.placeholder'), 'required' => true])
                <div class="adresvak">
                    <span class="veld-hint">{{ $t('news.new.name.address') }}</span>
                    <span class="adres">{{ $host }}{{ $prefix }}/<strong data-slug-preview>{{ $slug }}</strong></span>
                    <button type="button" class="tekstlink klein" data-slug-edit hidden>{{ $t('news.new.name.adjust') }}</button>
                </div>
                @include('made-cms-package-launcher::cms.pages.partials.field', ['name' => 'slug', 'label' => $t('news.new.name.slug'), 'value' => '', 'hint' => $t('news.new.name.slug_hint'), 'wrapper' => 'data-slug-veld'.($showSlug ? ' data-open' : '')])
                @if ($category !== null)
                    @include('made-cms-package-launcher::cms.news.partials.category-pills', ['category' => $category, 'label' => $t('news.new.name.category')])
                @endif
                <div class="knoppen">
                    <button type="button" class="knop" data-next hidden>{{ $t('news.new.next') }}</button>
                    <a class="tekstlink" href="{{ $indexUrl }}">{{ $t('news.new.cancel') }}</a>
                </div>
            </fieldset>

            <fieldset class="stapvak" data-stap="2" data-share data-config="{{ json_encode($sketch['config'], JSON_THROW_ON_ERROR) }}">
                <legend class="stapkop"><h2>{{ $t('news.new.listing.heading') }}</h2></legend>
                <p class="intro">{{ $t('news.new.listing.intro', ['path' => $listPath]) }}</p>

                <div class="berichtstap">
                    @include('made-cms-package-launcher::cms.news.partials.sketch')

                    <div class="berichtstap-velden">
                        @include('made-cms-package-launcher::cms.partials.photo-field', ['photo' => $photo])

                        @include('made-cms-package-launcher::cms.news.partials.summary-field', ['summary' => $sketch['summary']])
                    </div>
                </div>

                <div class="knoppen">
                    <button type="submit" class="knop" data-slot="share-save">{{ $t('news.new.submit') }}</button>
                    <button type="button" class="tekstlink" data-back hidden>{{ $t('news.new.back') }}</button>
                    <span class="sectienoot" data-slot="share-waiting" hidden>{{ $t('news.new.waiting') }}</span>
                    <span class="sectienoot">{{ $t('news.new.draft') }}</span>
                </div>
            </fieldset>
        </form>

        {{-- The picker and the crop step of the photo: dialogs, after the form. --}}
        @include('made-cms-package-launcher::cms.partials.media-picker', ['picker' => $photo['picker']])
        @include('made-cms-package-launcher::cms.partials.crop', ['crop' => $photo['crop']])
    </div>
@endsection

@push('scripts')
    <script type="module" src="{{ $photo['upload']['script'] }}"@if ($nonce) nonce="{{ $nonce }}"@endif></script>
    <script type="module" src="{{ $photo['crop']['script'] }}"@if ($nonce) nonce="{{ $nonce }}"@endif></script>
    <script type="module" src="{{ $photo['picker']['browser']['script'] }}"@if ($nonce) nonce="{{ $nonce }}"@endif></script>
    <script type="module" src="{{ $photo['script'] }}"@if ($nonce) nonce="{{ $nonce }}"@endif></script>
@endpush
