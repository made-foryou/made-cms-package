{{--
    The card "Hoe je link gedeeld wordt" (design 23, dark 24): a shared link as an app shows it (the image that is
    shared, the domain, and the title and the description from the card of Google), and the share image of the page,
    chosen from the media library, uploaded or dragged onto it, with what to warn about (the partial photo-field). It
    saves on its own with a plain form and holds for the site at once; share.js follows the field and redraws the card.
--}}
@php
    [$sourceBefore, $sourceAfter] = explode(':link', $t('pages.show.share.source'), 2) + ['', ''];
@endphp
<section class="kaart" id="made-cms-share" aria-labelledby="made-cms-share-kop">
    <div class="sectiekop">
        <h2 id="made-cms-share-kop">{{ $t('pages.show.share.heading') }}</h2>
        <span class="sectienoot">{{ $t('pages.show.share.caption') }}</span>
    </div>
    <form class="formulier" method="post" action="{{ $share['url'] }}" data-share data-config="{{ json_encode($share['config'], JSON_THROW_ON_ERROR) }}">
        @csrf
        @method('PUT')

        <div class="deellink-blok">
            <figure class="deellink">
                <figcaption class="sr-only">{{ $t('pages.show.share.preview') }}</figcaption>
                <span class="deellink-beeld" data-slot="share-preview"@if ($share['preview'] === null) hidden @endif>
                    <img src="{{ $share['preview'] ?? '' }}" alt="" data-slot="share-preview-image">
                </span>
                <span class="deellink-tekst">
                    <span class="deellink-domein">{{ $share['domain'] }}</span>
                    <span class="deellink-titel" data-slot="share-title">{{ $share['title'] }}</span>
                    <span class="deellink-omschrijving" data-slot="share-description"@if ($share['description'] === null) hidden @endif>{{ $share['description'] }}</span>
                </span>
            </figure>
            <p class="deellink-noot">
                {{ $sourceBefore }}<a class="tekstlink" href="#made-cms-google">{{ $t('pages.show.share.source_link') }}</a>{{ $sourceAfter }}
                <span data-slot="share-no-description"@if ($share['description'] !== null) hidden @endif>{{ $t('pages.show.share.no_description') }}</span>
            </p>
            @unless ($share['indexable'])
                <p class="deellink-noot">{{ $t('pages.show.share.noindex') }}</p>
            @endunless
        </div>

        @include('made-cms-package-launcher::cms.partials.photo-field', ['photo' => $share['photo']])

        <div class="deelvoet">
            <button type="submit" class="knop" data-slot="share-save" disabled>{{ $t('pages.show.save') }}</button>
            <span class="deelvoet-stand" data-slot="share-unsaved" hidden><span class="bol let" aria-hidden="true"></span>{{ $t('pages.show.share.unsaved') }}</span>
            <span class="sectienoot" data-slot="share-waiting" hidden>{{ $t('pages.show.share.waiting') }}</span>
            @if ($share['saved'])
                <span class="deelvoet-stand" role="status" data-slot="share-saved"><span class="bol goed" aria-hidden="true"></span>{{ $t('pages.show.share.saved') }}</span>
                <span class="sectienoot" data-slot="share-saved-text">{{ $t('pages.show.share.saved_text') }}</span>
            @endif
        </div>
    </form>
</section>
