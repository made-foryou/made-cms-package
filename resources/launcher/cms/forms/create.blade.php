@extends('made-cms-package-launcher::cms.layout', ['title' => $t('forms.new.title')])

{{--
    Nieuw formulier (design Formulieren 9.1, 9.2 and 9.4, dark row 10): one form in three steps. The name, what it begins
    with and what for; the fields of that start, to read; and what happens with a submission. Without a script every
    step shows and the form works the same; cms.js shows one at a time. Css shows the fields of the chosen start.
--}}
@php
    $check = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12l5 5L20 7"/></svg>';
    // The name of the form in a text, which follows what the editor types (cms.js).
    $named = '<span data-title-echo="name">'.e($t('forms.new.unnamed')).'</span>';
@endphp

@section('content')
    <div class="smalkolom">
        @include('made-cms-package-launcher::cms.pages.partials.trail', ['here' => $t('forms.new.title')])

        <form class="formulier nieuwformulier" method="post" action="{{ $storeUrl }}" data-wizard data-leave-warning="{{ $errors->any() ? 'refused' : 'changed' }}" data-busy="{{ $t('forms.new.busy') }}">
            @csrf
            <div class="stappen" data-stappen hidden>
                @for ($step = 1; $step <= $steps; $step++)
                    <span @class(['stap', 'actief' => $step === 1]) data-balk="{{ $step }}" aria-hidden="true"></span>
                @endfor
                <span class="stapnoot" data-stapnoot @for ($step = 1; $step <= $steps; $step++) data-tekst-{{ $step }}="{{ $t('forms.new.step', ['current' => $step, 'total' => $steps]) }}"@endfor>{{ $t('forms.new.step', ['current' => 1, 'total' => $steps]) }}</span>
            </div>

            <fieldset class="stapvak" data-stap="1">
                <legend class="stapkop"><h1 id="made-cms-titel">{{ $t('forms.new.kind.heading') }}</h1></legend>
                <p class="intro">{{ $t('forms.new.kind.intro') }}</p>
                @include('made-cms-package-launcher::cms.pages.partials.field', ['name' => 'name', 'label' => $t('forms.new.kind.name'), 'value' => '', 'placeholder' => $t('forms.new.kind.name_placeholder'), 'hint' => $t('forms.new.kind.name_hint'), 'required' => true, 'attributes' => 'maxlength="'.$nameLimit.'"'])
                <div class="beginmet" role="radiogroup" aria-labelledby="made-cms-begin">
                    <span class="schakel-label" id="made-cms-begin">{{ $t('forms.new.kind.start') }}</span>
                    <div class="keuzes soortkeuzes">
                        @foreach ($starts as $start)
                            <label class="keuzekaart soortkeuze">
                                <input type="radio" name="{{ $startField }}" value="{{ $start['value'] }}"{!! $start['chosen'] ? ' checked' : '' !!}>
                                <span class="keuzekaart-tekst">
                                    <span class="keuzekaart-naam">{{ $start['name'] }}</span>
                                    <span class="keuzekaart-uitleg">{{ $start['text'] }}</span>
                                    <span class="keuzekaart-velden">{{ implode(' · ', array_column($start['fields'], 'label')) }}</span>
                                </span>
                                <span class="vink" aria-hidden="true">{!! $check !!}</span>
                            </label>
                        @endforeach
                    </div>
                    @error($startField)
                        <p class="veld-fout" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                @include('made-cms-package-launcher::cms.pages.partials.field', ['name' => 'purpose', 'label' => $t('forms.new.kind.purpose'), 'value' => '', 'placeholder' => $t('forms.new.kind.purpose_placeholder'), 'hint' => $t('forms.new.kind.purpose_hint'), 'required' => false, 'attributes' => 'maxlength="'.$purposeLimit.'"'])
                <div class="knoppen">
                    <button type="button" class="knop" data-next hidden>{{ $t('forms.new.next') }}</button>
                    <a class="tekstlink" href="{{ $indexUrl }}">{{ $t('forms.new.cancel') }}</a>
                </div>
            </fieldset>

            <fieldset class="stapvak" data-stap="2">
                <legend class="stapkop"><h2 tabindex="-1">{!! $t('forms.new.fields.heading', ['form' => $named]) !!}</h2></legend>
                <p class="intro">{{ $t('forms.new.fields.intro') }}</p>
                @foreach ($starts as $start)
                    <section class="beginvelden" data-start="{{ $start['value'] }}" aria-label="{{ $start['name'] }}">
                        <div class="beginvelden-kop">
                            <span class="schakel-label">{{ $t('forms.new.fields.list') }}</span>
                            <span class="veld-hint">{{ $start['count'] }}</span>
                        </div>
                        <ol class="beginvelden-lijst">
                            @foreach ($start['fields'] as $field)
                                <li class="beginveld">
                                    <span class="beginveld-naam">{{ $field['label'] }}</span>
                                    <span class="veld-hint">{{ $field['kind'] }} · {{ $t($field['required'] ? 'forms.new.fields.required' : 'forms.new.fields.optional') }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </section>
                @endforeach
                <div class="knoppen">
                    <button type="button" class="knop" data-next hidden>{{ $t('forms.new.next') }}</button>
                    <button type="button" class="tekstlink" data-back hidden>{{ $t('forms.new.back') }}</button>
                </div>
            </fieldset>

            <fieldset class="stapvak" data-stap="3">
                <legend class="stapkop"><h2>{{ $t('forms.new.after.heading') }}</h2></legend>
                <p class="intro">{{ $t('forms.new.after.intro') }}</p>
                @include('made-cms-package-launcher::cms.forms.partials.settings', ['settings' => $settings, 'named' => $named])
                <div class="knoppen">
                    <button type="submit" class="knop">{{ $t('forms.new.submit') }}</button>
                    <button type="button" class="tekstlink" data-back hidden>{{ $t('forms.new.back') }}</button>
                    <span class="sectienoot">{{ $t('forms.new.draft') }}</span>
                </div>
            </fieldset>
        </form>
    </div>
@endsection
