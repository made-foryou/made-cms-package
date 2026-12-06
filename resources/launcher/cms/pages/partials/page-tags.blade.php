{{-- The tags of the page in the form of its basics: closed, with their names in the summary. Opslaan saves the ticks and
     the new name with the rest; tags_sent says the list came along, so no tick means no tags. After a refusal the ticks
     of the editor come back, and a refusal of the tags opens it. --}}
@php($tagsSent = old('tags_sent') !== null)
<details class="tagvak"{!! $errors->hasAny(['tags', 'new_tag']) ? ' open' : '' !!}>
    <summary class="tagvak-kop"><span class="schakel-tekst"><span class="schakel-label">{{ $t('pages.show.tags.label') }}</span><span class="tagvak-namen">@forelse ($tags['names'] as $name)<span class="boomrij-tag">{{ $name }}</span>@empty<span class="veld-hint">{{ $t('pages.show.tags.none') }}</span>@endforelse</span></span><span class="tagvak-kies" aria-hidden="true">{{ $t('pages.show.tags.choose') }}</span></summary>
    <div class="tagvak-inhoud">
        <input type="hidden" name="tags_sent" value="1">
        @if ($tags['options'] !== [])
            <div class="tagkeuze-lijst" role="group" aria-label="{{ $tags['label'] }}">
                @foreach ($tags['options'] as $tag)
                    @include('made-cms-package-launcher::cms.pages.partials.tag-option', ['checked' => $tagsSent ? in_array($tag['id'], (array) old('tags', [])) : $tag['checked']])
                @endforeach
            </div>
        @endif
        @error('tags')
            <p class="veld-fout" role="alert">{{ $message }}</p>
        @enderror
        <div @class(['veld', 'fout' => $errors->has('new_tag')])>
            <label for="made-cms-new_tag">{{ $t('pages.show.tags.new') }}</label>
            <input id="made-cms-new_tag" type="text" name="new_tag" value="{{ old('new_tag', '') }}" autocomplete="off" aria-describedby="made-cms-new_tag-hint{{ $errors->has('new_tag') ? ' made-cms-new_tag-fout' : '' }}"@error('new_tag') aria-invalid="true"@enderror>
            <p class="veld-hint" id="made-cms-new_tag-hint">{{ $t('pages.show.tags.new_hint') }}</p>
            @error('new_tag')
                <p class="veld-fout" id="made-cms-new_tag-fout">{{ $message }}</p>
            @enderror
        </div>
        <p class="veld-hint">{{ $t('pages.tags.only_here') }} <a class="tekstlink" href="{{ $tags['manageUrl'] }}">{{ $t('pages.tags.manage') }}</a></p>
    </div>
</details>
