{{--
    The card "De basis" of an article (Nieuws 3.1): its title, its address, its writer and whether visitors see the
    name. It saves on its own with a plain form and holds for the site at once (the partial card-foot); after a live
    article moved, it says where the address it left sends its visitors now.
--}}
@php
    $writerFields = ['title', 'slug', 'author_id', 'author_shown'];
    $oldWriter = old('author_id');
@endphp
<section class="kaart" aria-labelledby="made-cms-basis">
    <div class="sectiekop">
        <h2 id="made-cms-basis">{{ $words->text('basics.heading') }}</h2>
        <span class="sectienoot">{{ $words->text('basics.caption') }}</span>
    </div>
    @include('made-cms-package-launcher::cms.pages.partials.moved', ['moved' => $basics['moved']])
    <form class="formulier" method="post" action="{{ $basics['url'] }}" data-unsaved>
        @csrf
        @method('PUT')
        <div class="velden">
            @include('made-cms-package-launcher::cms.pages.partials.field', ['name' => 'title', 'label' => $words->text('title.label'), 'value' => $basics['title'], 'hint' => $words->text('title.hint'), 'required' => true])
            @include('made-cms-package-launcher::cms.pages.partials.field', ['name' => 'slug', 'label' => $words->text('slug.label'), 'value' => $basics['slug'], 'hint' => $basics['slugHint']])
            <div @class(['veld', 'fout' => $errors->has('author_id')])>
                <label for="made-cms-author_id">{{ $words->text('author.label') }}</label>
                <select id="made-cms-author_id" name="author_id" aria-describedby="made-cms-author_id-hint{{ $errors->has('author_id') ? ' made-cms-author_id-fout' : '' }}"@error('author_id') aria-invalid="true"@enderror>
                    @foreach ($basics['writers'] as $writer)
                        <option value="{{ $writer['value'] }}"{!! ($oldWriter === null ? $writer['chosen'] : (string) $oldWriter === $writer['value']) ? ' selected' : '' !!}>{{ $writer['label'] }}</option>
                    @endforeach
                </select>
                <p class="veld-hint" id="made-cms-author_id-hint">{{ $words->text('author.hint') }}</p>
                @error('author_id')
                    <p class="veld-fout" id="made-cms-author_id-fout">{{ $message }}</p>
                @enderror
            </div>
        </div>
        <div class="schakels">
            @include('made-cms-package-launcher::cms.pages.partials.switch', [
                'name' => 'author_shown',
                'label' => $words->text('author_shown.label'),
                'hint' => $words->text('author_shown.hint'),
                'checked' => $basics['authorShown'],
            ])
        </div>
        @include('made-cms-package-launcher::cms.partials.card-foot', ['foot' => [
            'save' => $words->text('save'),
            'unsaved' => $words->text('basics.unsaved'),
            'refused' => $errors->hasAny($writerFields),
            'saved' => $basics['saved'] ? $words->text('basics.saved') : null,
            'savedText' => null,
            'waiting' => null,
            'disabled' => false,
        ]])
    </form>
</section>
