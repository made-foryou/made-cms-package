{{--
    The category of a new article as pills (Nieuws 5.1): one radio per category in the order of the editor, "Geen
    categorie" last, the one used most chosen. Plain radios, so it works without a script.
--}}
<fieldset @class(['veld', 'keuzepillen', 'fout' => $errors->has('category')]) aria-describedby="made-cms-category-hint{{ $errors->has('category') ? ' made-cms-category-fout' : '' }}">
    <legend>{{ $label }}</legend>
    <div class="keuzepillen-rij">
        @foreach ($category['options'] as $option)
            <label class="keuzepil">
                <input type="radio" name="category" value="{{ $option['value'] }}"{!! $option['chosen'] ? ' checked' : '' !!}>
                <span>{{ $option['label'] }}</span>
            </label>
        @endforeach
    </div>
    <p class="veld-hint" id="made-cms-category-hint">{{ $category['hint'] }}</p>
    @error('category')
        <p class="veld-fout" id="made-cms-category-fout">{{ $message }}</p>
    @enderror
</fieldset>
