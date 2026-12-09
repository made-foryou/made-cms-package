{{--
    A sketch of the article in the list of the site, "zo ongeveer" (design 5.3, 5.4 and 3.1–3.3): the photo cut round its
    focal point, the date line, the title with its emphasis and the summary, or that the site shows the opening of the
    text. The CMS does not know how the site draws its list. share.js redraws it while the editor chooses and types
    (ArticleSketch).
--}}
@php
    // The title with its words between asterisks as <em>, as share.js draws it while the editor types.
    $sketchTitle = implode('', array_map(static fn (array $part): string => $part['emphasis'] ? '<em>'.e($part['text']).'</em>' : e($part['text']), $sketch['title']));
@endphp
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
            <span class="deellink-domein">{{ $sketch['date'] }}</span>
            <span class="deellink-titel" data-slot="share-title">{!! $sketchTitle !!}</span>
            <span class="deellink-omschrijving" data-slot="share-description"@if ($sketch['summary'] === '') hidden @endif>{{ $sketch['summary'] }}</span>
            <span class="schetskaart-noot" data-slot="share-no-description"@if ($sketch['summary'] !== '') hidden @endif>{{ $t('news.new.listing.sketch_no_summary') }}</span>
        </span>
    </figure>
    <p class="deellink-noot">{{ $t('news.new.listing.sketch', ['path' => $listPath]) }}</p>
</div>
