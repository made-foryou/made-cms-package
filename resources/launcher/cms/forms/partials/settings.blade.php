{{--
    What happens with a submission (design Formulieren 9.4): $settings of Http\Cms\FormSettings, and $named: the name of the
    form as markup, for the subject of the confirmation. Three cards of the form they stand in. "Na het versturen" is a
    text or a page: css shows the field of the choice, and the server reads only that one.
--}}
@php
    $messageDescribed = 'made-cms-thanks_message-hint'.($errors->has('thanks_message') ? ' made-cms-thanks_message-fout' : '');
    $pageDescribed = 'made-cms-thanks_page-hint'.($errors->has('thanks_page') ? ' made-cms-thanks_page-fout' : '');
@endphp
<section class="kaart" aria-labelledby="made-cms-mailen">
    <h3 id="made-cms-mailen">{{ $t('forms.settings.mail.heading') }}</h3>
    <p class="kaart-tekst">{{ $t('forms.settings.mail.intro') }}</p>
    @include('made-cms-package-launcher::cms.pages.partials.field', ['name' => 'mail_to', 'label' => $t('forms.settings.mail.label'), 'value' => '', 'inputType' => 'email', 'hint' => $settings['addressHint'], 'placeholder' => null, 'required' => $settings['needsAddress'], 'attributes' => ''])
</section>

<section class="kaart" aria-labelledby="made-cms-bevestiging">
    <h3 id="made-cms-bevestiging">{{ $t('forms.settings.confirmation.heading') }}</h3>
    @include('made-cms-package-launcher::cms.pages.partials.switch', ['name' => 'confirms', 'label' => $t('forms.settings.confirmation.label'), 'hint' => $t('forms.settings.confirmation.hint'), 'checked' => true])
    <p class="bevestiging-onderwerp"><span class="veld-hint">{{ $t('forms.settings.confirmation.subject') }}</span> {!! str_replace(':form', $named, e($settings['subject'])) !!}</p>
</section>

<section class="kaart naversturen" aria-labelledby="made-cms-na-versturen">
    <h3 id="made-cms-na-versturen">{{ $t('forms.settings.thanks.heading') }}</h3>
    <div class="segmenten" role="radiogroup" aria-labelledby="made-cms-na-versturen">
        @foreach (['message', 'page'] as $kind)
            <label class="segment"><input type="radio" name="after_sending" value="{{ $kind }}"{!! $settings['afterSending'] === $kind ? ' checked' : '' !!}><span>{{ $t('forms.settings.thanks.'.$kind) }}</span></label>
        @endforeach
    </div>
    @error('after_sending')
        <p class="veld-fout" role="alert">{{ $message }}</p>
    @enderror
    <div @class(['veld', 'naversturen-tekst', 'fout' => $errors->has('thanks_message')])>
        <label for="made-cms-thanks_message">{{ $t('forms.settings.thanks.message_label') }}</label>
        <textarea id="made-cms-thanks_message" name="thanks_message" rows="3" maxlength="{{ $settings['thanksLimit'] }}" aria-describedby="{{ $messageDescribed }}"@error('thanks_message') aria-invalid="true"@enderror>{{ old('thanks_message', '') }}</textarea>
        <p class="veld-hint" id="made-cms-thanks_message-hint">{{ $settings['messageHint'] }}</p>
        @error('thanks_message')
            <p class="veld-fout" id="made-cms-thanks_message-fout">{{ $message }}</p>
        @enderror
    </div>
    <div @class(['veld', 'naversturen-pagina', 'fout' => $errors->has('thanks_page')])>
        <label for="made-cms-thanks_page">{{ $t('forms.settings.thanks.page_label') }}</label>
        <select id="made-cms-thanks_page" name="thanks_page" aria-describedby="{{ $pageDescribed }}"@error('thanks_page') aria-invalid="true"@enderror>
            <option value="">{{ $t('forms.settings.thanks.page_none') }}</option>
            @foreach ($settings['pages'] as $page)
                <option value="{{ $page['id'] }}"{!! (string) $page['id'] === $settings['thanksPage'] ? ' selected' : '' !!}>{{ $page['label'] }}</option>
            @endforeach
        </select>
        <p class="veld-hint" id="made-cms-thanks_page-hint">{{ $t('forms.settings.thanks.page_hint') }}</p>
        @error('thanks_page')
            <p class="veld-fout" id="made-cms-thanks_page-fout">{{ $message }}</p>
        @enderror
    </div>
</section>
