{{--
    The field of one photo of the media library (Http\Cms\PhotoField, as $photo): its value, the file it holds or that
    it holds none, the upload field, the buttons and what to warn about. share.js follows it from the element with
    data-share around it (the picker, the upload field, the crop step and a photo dragged onto it); the picker and the
    crop step are dialogs the page includes after its form.
--}}
@php
    $file = $photo['file'];
    $texts = $photo['texts'];
    $altBlank = ($file['alt'] ?? null) === null || trim((string) $file['alt']) === '';
    $altMissing = $altBlank && ($file['decorative'] ?? false) !== true;
@endphp
<input type="hidden" name="{{ $photo['name'] }}" value="{{ $photo['value'] }}" data-slot="share-value">
<div class="deelveld">
    <div class="deelveld-kop">
        <span class="deelveld-label" id="{{ $photo['id'] }}-label">{{ $texts['label'] }}</span>
        @if ($texts['hint'] !== '')
            <span class="sectienoot">{{ $texts['hint'] }}</span>
        @endif
    </div>
    <div class="deelveld-vak" role="group" aria-labelledby="{{ $photo['id'] }}-label" data-slot="share-drop">
        <div class="deelveld-bestand" data-slot="share-file"@if ($file === null) hidden @endif>
            <span class="deelveld-mini" aria-hidden="true" data-slot="share-mini">
                <img src="{{ $file['thumb'] ?? '' }}" alt="" data-slot="share-thumb">
                <span class="deelveld-band eerste"></span>
                <span class="deelveld-band tweede"></span>
            </span>
            <span class="deelveld-info">
                <span class="deelveld-naam" data-slot="share-name">{{ $file === null ? '' : $file['name'].'.'.$file['extension'] }}</span>
                <span class="sectienoot" data-slot="share-meta">{{ $file === null ? '' : ($file['folder'] === null ? $file['meta'] : strtr($texts['meta'], [':meta' => $file['meta'], ':folder' => $file['folder']])) }}</span>
                <span class="deelveld-alt" data-slot="share-alt" data-alt="{{ $altMissing ? 'missing' : 'set' }}">
                    <span class="deelveld-alt-bol" role="img" aria-label="{{ $texts['no_alt_line'] }}"></span>
                    <span data-slot="share-alt-text">{{ $altMissing ? $texts['no_alt_line'] : ($altBlank ? $texts['decorative_line'] : strtr($texts['alt_line'], [':alt' => $file['alt']])) }}</span>
                </span>
            </span>
        </div>
        <div class="deelveld-leeg" data-slot="share-empty"@if ($file !== null) hidden @endif>
            <span class="deelveld-leeg-vlak" aria-hidden="true"></span>
            <span>{{ $texts['empty'] }}</span>
        </div>
        <div class="deelveld-upload" data-slot="share-upload" hidden>
            @include('made-cms-package-launcher::cms.partials.upload', ['upload' => $photo['upload']])
        </div>
        <div class="deelveld-knoppen">
            <button type="button" class="actie klein" aria-haspopup="dialog" data-slot="share-pick">{{ $texts['pick'] }}</button>
            <button type="button" class="actie klein" data-slot="share-upload-button">{{ $texts['upload'] }}</button>
            <button type="button" class="actie klein" aria-haspopup="dialog" data-slot="share-crop"@unless ($photo['shown'] && ($file['croppable'] ?? false)) hidden @endunless>{{ $texts['crop'] }}</button>
            <button type="button" class="deelveld-kruis" aria-label="{{ $texts['remove'] }}" title="{{ $texts['remove'] }}" data-slot="share-remove"@if ($photo['value'] === null) hidden @endif>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
            <button type="button" class="tekstlink klein" data-slot="share-cancel" hidden>{{ $texts['cancel'] }}</button>
        </div>
    </div>
    @error($photo['name'])
        <div class="melding alarm" role="alert">
            <span class="bol alarm" aria-hidden="true"></span>
            <span class="melding-tekst"><strong>{{ $texts['failed_title'] }}</strong> {{ $message }} {{ $texts['failed'] }}</span>
        </div>
    @enderror
    <div class="meldingen" data-slot="share-notices">
        @foreach ($photo['notices'] as $notice)
            <div class="melding{{ $notice['tone'] === '' ? '' : ' '.$notice['tone'] }}">
                <span class="bol{{ $notice['tone'] === '' ? '' : ' '.$notice['tone'] }}" aria-hidden="true"></span>
                <span class="melding-tekst">@if ($notice['title'] !== '')<strong>{{ $notice['title'] }}</strong> @endif{{ $notice['text'] }}@if ($notice['link'] !== null) <a class="tekstlink" href="{{ $notice['link']['href'] }}">{{ $notice['link']['text'] }} <span aria-hidden="true">→</span></a>@endif</span>
            </div>
        @endforeach
    </div>
</div>
