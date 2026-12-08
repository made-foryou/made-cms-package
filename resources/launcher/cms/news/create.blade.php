@extends('made-cms-package-launcher::cms.layout', ['title' => $t('news.new.title')])

{{--
    Nieuw bericht (design 5.1–5.4, dark 6.1–6.4): one form in two steps, the title and the address, then the photo and
    the summary beside a sketch of the article in the list of the site. Without a script both steps show and the form
    works the same; cms.js shows one at a time, share.js follows the photo field and the sketch.
--}}
@php
    $slug = (string) old('slug', '');
    $showSlug = $slug !== '' || $errors->has('slug');
    $summary = (string) old('summary', '');
    $summaryLength = mb_strlen(trim((string) preg_replace('/\s+/u', ' ', $summary)));
    $count = static fn (string $key): string => $t('news.new.listing.'.$key, ['count' => ':count', 'limit' => ':limit']);
    $counted = static fn (string $key): string => $t('news.new.listing.'.$key, ['count' => $summaryLength, 'limit' => $summaryLimit]);
    // The title with its words between asterisks as <em>, as share.js draws it while the editor types.
    $sketchTitle = implode('', array_map(static fn (array $part): string => $part['emphasis'] ? '<em>'.e($part['text']).'</em>' : e($part['text']), $sketch['title']));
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
                <div class="knoppen">
                    <button type="button" class="knop" data-next hidden>{{ $t('news.new.next') }}</button>
                    <a class="tekstlink" href="{{ $indexUrl }}">{{ $t('news.new.cancel') }}</a>
                </div>
            </fieldset>

            <fieldset class="stapvak" data-stap="2" data-share data-config="{{ json_encode($sketch['config'], JSON_THROW_ON_ERROR) }}">
                <legend class="stapkop"><h2>{{ $t('news.new.listing.heading') }}</h2></legend>
                <p class="intro">{{ $t('news.new.listing.intro', ['path' => $listPath]) }}</p>

                <div class="berichtstap">
                    <div class="schets">
                        <figure class="deellink schetskaart">
                            <figcaption class="sr-only">{{ $t('news.new.listing.sketch', ['path' => $listPath]) }}</figcaption>
                            <span class="schetskaart-beeld">
                                <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3" y="5" width="18" height="14" rx="3"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-8 8"/></svg>
                                <span class="schetskaart-foto" data-slot="share-preview"@if ($sketch['preview'] === null) hidden @endif>
                                    <img src="{{ $sketch['preview'] ?? '' }}" alt="" data-slot="share-preview-image">
                                </span>
                            </span>
                            <span class="deellink-tekst">
                                <span class="deellink-domein">{{ $t('news.new.listing.sketch_date') }}</span>
                                <span class="deellink-titel" data-slot="share-title">{!! $sketchTitle !!}</span>
                                <span class="deellink-omschrijving" data-slot="share-description"@if ($summary === '') hidden @endif>{{ $summary }}</span>
                                <span class="schetskaart-noot" data-slot="share-no-description"@if ($summary !== '') hidden @endif>{{ $t('news.new.listing.sketch_no_summary') }}</span>
                            </span>
                        </figure>
                        <p class="deellink-noot">{{ $t('news.new.listing.sketch', ['path' => $listPath]) }}</p>
                    </div>

                    <div class="berichtstap-velden">
                        @include('made-cms-package-launcher::cms.partials.photo-field', ['photo' => $photo])

                        <div @class(['veld', 'fout' => $errors->has('summary')])>
                            <label for="made-cms-summary">{{ $t('news.new.listing.summary') }}</label>
                            <textarea id="made-cms-summary" name="summary" rows="5" placeholder="{{ $t('news.new.listing.summary_placeholder') }}" aria-describedby="made-cms-summary-teller{{ $errors->has('summary') ? ' made-cms-summary-fout' : '' }}"@error('summary') aria-invalid="true"@enderror>{{ $summary }}</textarea>
                            <p @class(['veld-hint', 'veld-teller', 'te-lang' => $summaryLength > $summaryLimit]) id="made-cms-summary-teller" data-teller="summary" data-limit="{{ $summaryLimit }}" data-tekst="{{ $count('count') }}" data-tekst-leeg="{{ $count('count_empty') }}" data-tekst-lang="{{ $count('count_long') }}">{{ $summaryLength === 0 ? $counted('count_empty') : ($summaryLength > $summaryLimit ? $counted('count_long') : $counted('count')) }}</p>
                            @error('summary')
                                <p class="veld-fout" id="made-cms-summary-fout">{{ $message }}</p>
                            @enderror
                        </div>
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
