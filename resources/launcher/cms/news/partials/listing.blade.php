{{--
    The card "In de lijst" of an article (Nieuws 3.1): a sketch of the article in the list of the site beside its photo
    and its summary, as in the second step of Nieuw bericht (the partials sketch and summary-field, the photo field).
    It saves on its own with a plain form and holds for the site at once (the partial card-foot); share.js follows the
    photo and the summary in the sketch and keeps the title the server drew.
--}}
<section class="kaart" aria-labelledby="made-cms-lijst">
    <div class="sectiekop">
        <h2 id="made-cms-lijst">{{ $words->text('listing.heading') }}</h2>
        <span class="sectienoot">{{ $words->text('listing.caption', ['path' => $listPath]) }}</span>
    </div>
    <form class="formulier" method="post" action="{{ $listing['url'] }}" data-share data-unsaved data-config="{{ json_encode($listing['sketch']['config'], JSON_THROW_ON_ERROR) }}">
        @csrf
        @method('PUT')
        <div class="berichtstap">
            @include('made-cms-package-launcher::cms.news.partials.sketch', ['sketch' => $listing['sketch']])

            <div class="berichtstap-velden">
                @include('made-cms-package-launcher::cms.partials.photo-field', ['photo' => $listing['photo']])

                @include('made-cms-package-launcher::cms.news.partials.summary-field', ['summary' => $listing['sketch']['summary'], 'summaryLimit' => $listing['summaryLimit']])
            </div>
        </div>
        @include('made-cms-package-launcher::cms.partials.card-foot', ['foot' => [
            'save' => $words->text('save'),
            'unsaved' => $words->text('listing.unsaved'),
            'refused' => $errors->hasAny(['photo', 'summary']),
            'saved' => $listing['saved'] ? $words->text('listing.saved') : null,
            'savedText' => null,
            'waiting' => $words->text('listing.waiting'),
            'disabled' => false,
        ]])
    </form>
</section>
