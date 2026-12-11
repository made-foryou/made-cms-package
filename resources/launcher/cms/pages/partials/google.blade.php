{{--
    The card "Hoe Google hem ziet" (design 15.2) on the screen of a page or an article, in the words of its screen
    ($words, CardWords): the result in Google, the title and the description in Google with their counters, and the
    switches for the sitemap and noindex, which a hidden page overrules. It saves on its own and holds for the site at
    once; cms.js keeps the counters, the result and the hint of the sitemap up to date while the editor types.
--}}
@php
    $titleValue = (string) old('meta_title', $meta['title']);
    $descriptionValue = (string) old('meta_description', $meta['description']);
    $counter = static fn (array $count): string => trim('veld-hint veld-teller '.($count['state'] ?? ''));
@endphp
<section class="kaart" id="made-cms-google" aria-labelledby="made-cms-google-kop">
    <div class="sectiekop">
        <h2 id="made-cms-google-kop">{{ $words->text('meta.heading') }}</h2>
        @if ($meta['overviewUrl'] !== null)
            <a class="tekstlink klein" href="{{ $meta['overviewUrl'] }}">{{ $words->text('meta.overview') }}</a>
        @endif
    </div>
    @if ($meta['saved'])
        <div class="melding" role="status">
            <span class="bol goed" aria-hidden="true"></span>
            <span class="melding-tekst">{{ $words->text('meta.saved') }}</span>
        </div>
    @endif
    <form class="formulier" method="post" action="{{ $meta['url'] }}" data-meta data-config="{{ json_encode($meta['config'], JSON_THROW_ON_ERROR) }}">
        @csrf
        @method('PUT')
        @include('made-cms-package-launcher::cms.partials.google-result', [
            'address' => $meta['address'],
            'title' => $meta['shownTitle'],
            'description' => $meta['shownDescription'],
            'empty' => $words->text('meta.preview_empty'),
            'caption' => $words->text('meta.preview'),
            'captionShown' => false,
        ])
        <div class="velden">
            <div @class(['veld', 'fout' => $errors->has('meta_title')])>
                <label for="made-cms-meta_title">{{ $words->text('meta.title.label') }}</label>
                <input id="made-cms-meta_title" type="text" name="meta_title" value="{{ $titleValue }}" placeholder="{{ $meta['fallback'] }}" autocomplete="off" aria-describedby="made-cms-meta_title-teller{{ $errors->has('meta_title') ? ' made-cms-meta_title-fout' : '' }}"@error('meta_title') aria-invalid="true"@enderror data-meta-field="title">
                <p class="{{ $counter($meta['titleCount']) }}" id="made-cms-meta_title-teller" data-meta-count="title">{{ $words->text('meta.'.$meta['titleCount']['key'], $meta['titleCount']['replace']) }}</p>
                @error('meta_title')
                    <p class="veld-fout" id="made-cms-meta_title-fout">{{ $message }}</p>
                @enderror
            </div>
            <div @class(['veld', 'fout' => $errors->has('meta_description')])>
                <label for="made-cms-meta_description">{{ $words->text('meta.description.label') }}</label>
                <textarea id="made-cms-meta_description" name="meta_description" rows="3" placeholder="{{ $meta['descriptionFallback'] ?? $words->text('meta.description.placeholder') }}" aria-describedby="made-cms-meta_description-teller{{ $errors->has('meta_description') ? ' made-cms-meta_description-fout' : '' }}"@error('meta_description') aria-invalid="true"@enderror data-meta-field="description">{{ $descriptionValue }}</textarea>
                <p class="{{ $counter($meta['descriptionCount']) }}" id="made-cms-meta_description-teller" data-meta-count="description">{{ $words->text('meta.'.$meta['descriptionCount']['key'], $meta['descriptionCount']['replace']) }}</p>
                @error('meta_description')
                    <p class="veld-fout" id="made-cms-meta_description-fout">{{ $message }}</p>
                @enderror
            </div>
        </div>
        @if ($meta['hidden'])
            <p class="kaart-tekst">{{ $words->text('meta.hidden') }}</p>
        @endif
        <div class="schakels">
            @if ($meta['sitemap'])
                @include('made-cms-package-launcher::cms.pages.partials.switch', [
                    'name' => 'in_sitemap',
                    'label' => $words->text('meta.in_sitemap.label'),
                    'hint' => $meta['indexable'] ? $words->text('meta.in_sitemap.hint') : $words->text('meta.in_sitemap.noindex'),
                    'checked' => $meta['inSitemap'],
                    'note' => $meta['googleSeen'],
                ])
            @else
                <input type="hidden" name="in_sitemap" value="{{ $meta['inSitemap'] ? 1 : 0 }}">
            @endif
            @include('made-cms-package-launcher::cms.pages.partials.switch', [
                'name' => 'indexable',
                'label' => $words->text('meta.indexable.label'),
                'hint' => $words->text('meta.indexable.hint'),
                'checked' => $meta['indexable'],
            ])
        </div>
        <div class="knoppen">
            <button type="submit" class="knop">{{ $words->text('save') }}</button>
        </div>
    </form>
</section>
