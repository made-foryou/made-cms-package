{{--
    The card "Hoe je link gedeeld wordt" (design 23, dark 24) on the screen of a page or an article, in the words of its
    screen ($words, CardWords): a shared link as an app shows it (the image that is shared, the domain, and the title
    and the description from the card of Google), and the share image of the page, chosen from the media library,
    uploaded or dragged onto it, with what to warn about (the partial photo-field). It saves on its own with a plain
    form and holds for the site at once (the partial card-foot); share.js follows the field and redraws the card.
--}}
@php
    [$sourceBefore, $sourceAfter] = explode(':link', $words->text('share.source'), 2) + ['', ''];
@endphp
<section class="kaart" id="made-cms-share" aria-labelledby="made-cms-share-kop">
    <div class="sectiekop">
        <h2 id="made-cms-share-kop">{{ $words->text('share.heading') }}</h2>
        <span class="sectienoot">{{ $words->text('share.caption') }}</span>
    </div>
    <form class="formulier" method="post" action="{{ $share['url'] }}" data-share data-unsaved data-config="{{ json_encode($share['config'], JSON_THROW_ON_ERROR) }}">
        @csrf
        @method('PUT')

        <div class="deellink-blok">
            <figure class="deellink">
                <figcaption class="sr-only">{{ $words->text('share.preview') }}</figcaption>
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
                {{ $sourceBefore }}<a class="tekstlink" href="#made-cms-google">{{ $words->text('share.source_link') }}</a>{{ $sourceAfter }}
                <span data-slot="share-no-description"@if ($share['description'] !== null) hidden @endif>{{ $words->text('share.no_description') }}</span>
            </p>
            @unless ($share['indexable'])
                <p class="deellink-noot">{{ $words->text('share.noindex') }}</p>
            @endunless
        </div>

        @include('made-cms-package-launcher::cms.partials.photo-field', ['photo' => $share['photo']])

        @include('made-cms-package-launcher::cms.partials.card-foot', ['foot' => [
            'save' => $words->text('save'),
            'unsaved' => $words->text('share.unsaved'),
            'refused' => false,
            'saved' => $share['saved'] ? $words->text('share.saved') : null,
            'savedText' => $share['saved'] ? $words->text('share.saved_text') : null,
            'waiting' => $words->text('share.waiting'),
            'disabled' => true,
        ]])
    </form>
</section>
