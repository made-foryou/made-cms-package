{{--
    The edit shell: the bar with the page and its status, the site in a frame of the same origin, and the side panel.
    edit.js draws an outline over every [data-cms-strip] in the frame from the template below; the side panel shows the
    opbouw of the page (structure.js) or the fields of the chosen strip (panel.js).
--}}
@php
    $title = $t('cms.edit.title', ['page' => $page['title']]);
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" data-theme="{{ $appearance['theme'] }}">
<head>
@include('made-cms-package-launcher::cms.partials.head')
</head>
<body class="bewerken">
<div class="bewerkschil" data-edit-shell>
    {{-- The focus rests on the bar once the line of what is new went with the news (data-return of the panel). --}}
    <header class="bewerkbalk" id="made-cms-balk" tabindex="-1" role="region" aria-label="{{ $t('cms.edit.bar') }}">
        <div class="bewerkbalk-links">
            <a class="bewerkbalk-merk" href="{{ $startUrl }}" title="{{ $t('cms.edit.start') }}" aria-label="{{ $t('cms.edit.start') }}">
                <svg viewBox="0 0 120 120" width="28" height="28" aria-hidden="true" focusable="false"><rect width="120" height="120" rx="34" fill="#f3f1e8"/><path d="M45 92 L75 28" fill="none" stroke="#be8a1c" stroke-width="21" stroke-linecap="round"/></svg>
            </a>
            {{-- A plain link, so it works without script too; bar.js waits for the side panel to save first. --}}
            <a class="bewerkbalk-terug" data-slot="bar-pages" href="{{ $pagesUrl }}" aria-label="{{ $pagesLabel }}">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M15 6l-6 6 6 6"/></svg>
                <span class="wachtstreep" data-slot="bar-pages-wait" aria-hidden="true" hidden></span>
                <span data-slot="bar-pages-text">{{ $pagesText }}</span>
            </a>
            <span class="bewerkbalk-streep" aria-hidden="true"></span>
            <span class="bewerkbalk-site">{{ $site }}</span>
            <span class="bewerkbalk-slash" aria-hidden="true">/</span>
            <span class="bewerkbalk-pagina">{{ $page['title'] }}</span>
            <span class="status{{ $page['live'] ? ' live' : '' }}" data-slot="bar-page">{{ $t('pages.status.'.$page['status']) }}</span>
        </div>
        {{-- bar.js keeps the state of the draft up to date, publishes or discards it and leaves the shell. --}}
        <div class="bewerkbalk-rechts">
            <span class="bewerkbalk-stand" role="status" data-slot="bar-state">{{ $draft['label'] }}</span>
            <button type="button" class="bewerkbalk-link" data-slot="bar-stay" aria-label="{{ $t('cms.edit.bar_texts.stay_label') }}" hidden>{{ $t('cms.edit.bar_texts.stay') }}</button>
            <details class="bevestig bewerkbalk-weggooien" data-slot="bar-discard"{{ $draft['discardable'] ? '' : ' hidden' }}>
                <summary class="bewerkbalk-link" aria-label="{{ $t('cms.edit.discard') }}"><span class="lang">{{ $t('cms.edit.discard') }}</span><span class="kort" aria-hidden="true">{{ $t('cms.edit.discard_short') }}</span></summary>
                <div class="bewerkbalk-vlak">
                    <p data-slot="bar-discard-text">{{ $draft['discard_text'] }}</p>
                    <button type="button" class="knop gevaar" data-slot="bar-discard-confirm">{{ $t('cms.edit.discard_confirm') }}</button>
                </div>
            </details>
            @if ($previewUrl !== null)
                <a class="bewerkbalk-link" href="{{ $previewUrl }}" target="_blank" rel="noopener">{{ $t('cms.edit.preview') }}<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M7 17L17 7"/><path d="M9 7h8v8"/></svg><span class="sr-only"> {{ $t('cms.edit.new_tab') }}</span></a>
            @endif
            <span class="bewerkbalk-anker">
                <a class="bewerkbalk-stop" data-slot="bar-stop" href="{{ $stopUrl }}">
                    <span class="wachtstreep" data-slot="bar-stop-wait" aria-hidden="true" hidden></span>
                    <span data-slot="bar-stop-text">{{ $t('cms.edit.stop') }}</span>
                </a>
                <div class="bewerkbalk-vlak bewerkbalk-keuze" role="dialog" aria-labelledby="bar-stop-title" data-slot="bar-stop-choice" hidden>
                    <strong id="bar-stop-title" data-slot="bar-stop-title">{{ $draft['stop_title'] }}</strong>
                    <p data-slot="bar-stop-text-choice">{{ $draft['stop_text'] }}</p>
                    <div class="bewerkbalk-keuze-knoppen">
                        <button type="button" class="knop stil" data-slot="bar-stop-leave">{{ $t('cms.edit.stop_leave') }}</button>
                        <button type="button" class="knop" data-slot="bar-stop-publish">{{ $t('cms.edit.publish') }}</button>
                    </div>
                    <p class="bewerkbalk-keuze-hint">{{ $t('cms.edit.stop_escape') }}</p>
                </div>
            </span>
            <button type="button" class="bewerkbalk-knop" data-slot="bar-publish"{{ $draft['publishable'] ? '' : ' disabled' }}{{ $draft['scheduled'] === null ? '' : ' hidden' }}>{{ $t('cms.edit.publish') }}</button>
            {{-- A planned publication takes the place of "Publiceren": the moment, and a choice to publish at once or change it. --}}
            <details class="bevestig bewerkbalk-gepland" data-slot="bar-scheduled"{{ $draft['scheduled'] === null ? ' hidden' : '' }}>
                <summary class="bewerkbalk-knop" data-slot="bar-scheduled-summary">{{ $draft['scheduled']['label'] ?? '' }}</summary>
                <div class="bewerkbalk-vlak">
                    <p data-slot="bar-scheduled-text">{{ $draft['scheduled']['text'] ?? '' }}</p>
                    <div class="bewerkbalk-keuze-knoppen">
                        <a class="knop stil" data-slot="bar-scheduled-change" href="{{ $scheduleUrl }}">{{ $t('cms.edit.scheduled_change') }}</a>
                        <button type="button" class="knop" data-slot="bar-scheduled-publish">{{ $t('cms.edit.scheduled_publish') }}</button>
                    </div>
                </div>
            </details>
            @include('made-cms-package-launcher::partials.account-menu', [
                'profile' => $editor,
                'place' => 'edit',
                'accountPage' => $account['url'],
                'whatsNew' => $whatsNew['url'],
                'logout' => $logoutUrl,
                'themeAction' => $themeUrl,
                'theme' => $appearance['theme'],
                'token' => csrf_token(),
                'locale' => $locale,
            ])
        </div>
        {{-- The full text of a refusal of the bar ("Niet opgeslagen: Hero — …"), on a line of its own under the bar. --}}
        <p class="bewerkbalk-melding" role="status" data-slot="bar-notice" hidden></p>
        @if ($whatsNewBar !== null)
            {{--
                Whoever logs in on the site never passes Start, so the bar says that the CMS was updated, on the same line
                as a refusal and after it: css hides this line while a refusal shows. whats-new.js opens the panel from
                the link and notes the version as seen; once that is stored the line goes (data-whats-new-news).
            --}}
            <div class="bewerkbalk-nieuws" role="status" data-whats-new-news>
                <span class="bewerkbalk-nieuws-streep" aria-hidden="true"></span>
                <span class="bewerkbalk-nieuws-tekst"><strong>{{ $t('whats_new.bar.updated') }}</strong>@if ($whatsNewBar['text'] !== null)<span class="lang"> {{ $t('whats_new.bar.more', ['text' => $whatsNewBar['text']]) }}</span>@endif</span>
                <a class="bewerkbalk-link" href="{{ $whatsNew['url'] }}" target="_blank" rel="noopener" data-whats-new-open>{{ $t('whats_new.bar.read') }}</a>
                <button type="button" class="bewerkbalk-link bewerkbalk-nieuws-sluit" aria-label="{{ $t('whats_new.bar.dismiss_label') }}" data-whats-new-dismiss>{{ $t('whats_new.bar.dismiss') }}</button>
            </div>
        @endif
        <span class="bewerkbalk-voortgang" data-slot="bar-progress" aria-hidden="true" hidden></span>
    </header>
    <div class="bewerkromp">
        @if ($frameUrl !== null)
            <iframe class="bewerkframe" src="{{ $frameUrl }}" title="{{ $t('cms.edit.frame', ['page' => $page['title']]) }}" name="made-cms-site"></iframe>
        @else
            <div class="bewerkframe bewerkframe-leeg"><p class="intro">{{ $t('cms.edit.no_address') }}</p></div>
        @endif
        <aside class="bewerkpaneel" aria-label="{{ $t('cms.edit.panel') }}">
            {{-- structure.js fills the head for the opbouw, the catalogue and the chosen strip. --}}
            <div class="bewerkpaneel-kop" data-slot="head">
                <div class="bewerkpaneel-titel">
                    <span class="eyebrow" data-slot="head-eyebrow">{{ $t('cms.edit.structure') }}</span>
                    <h2 data-slot="head-name">{{ $page['title'] }}</h2>
                    <span class="bewerkpaneel-sub" data-slot="head-sub">{{ $counts }} · {{ $t('cms.edit.structure_texts.sub_structure') }}</span>
                </div>
                <span class="bewerkpaneel-positie" data-slot="head-position">{{ $t('cms.edit.structure_texts.page') }}</span>
            </div>
            @if ($headingLevels)
                {{-- Whoever chooses the level of a heading switches between the opbouw and the headings of the page (design 11.21). --}}
                <div class="tabs" role="tablist" aria-label="{{ $t('cms.edit.tabs') }}" data-slot="head-tabs">
                    <button type="button" class="tab" role="tab" id="paneel-tab-opbouw" aria-selected="true" aria-controls="paneel-opbouw" data-slot="head-tab-structure">{{ $t('cms.edit.structure') }}</button>
                    <button type="button" class="tab" role="tab" id="paneel-tab-koppen" aria-selected="false" aria-controls="paneel-koppen" tabindex="-1" data-slot="head-tab-headings">{{ $t('cms.edit.headings') }}</button>
                </div>
            @endif
            {{-- The opbouw (design 11.6–11.13): every strip of the page in order; structure.js adds, moves and removes them. --}}
            <div class="opbouw-deel" id="paneel-opbouw" data-slot="structure"@if ($headingLevels) role="tabpanel" aria-labelledby="paneel-tab-opbouw"@endif>
                <div class="meldingen" data-slot="structure-notices"></div>
                <div class="opbouw-leeg" data-slot="structure-empty" hidden>
                    <span class="opbouw-leeg-titel">{{ $t('cms.edit.empty_title') }}</span>
                    <span class="veld-hint">{{ $t('cms.edit.empty_text') }}</span>
                    <button type="button" class="knop" data-slot="structure-first">{{ $t('cms.edit.empty_add') }}</button>
                </div>
                <div class="opbouw-lijst" data-slot="structure-filled">
                    <ol class="opbouw" aria-label="{{ $t('cms.edit.structure_list') }}" data-slot="structure-list"></ol>
                    <button type="button" class="actie opbouw-toevoegen" data-slot="structure-add">{{ $t('cms.edit.structure_add') }}</button>
                    <p class="opbouw-status" role="status" data-slot="structure-status"></p>
                    <p class="veld-hint" id="opbouw-greephint">{{ $t('cms.edit.structure_drag_hint') }}</p>
                </div>
            </div>
            {{-- The catalogue: the strip types of the site; one click places a new strip at the chosen place. --}}
            <div class="opbouw-deel" data-slot="catalogue" hidden>
                <nav class="kruimel" aria-label="{{ $t('cms.edit.breadcrumb') }}">
                    <button type="button" class="actie klein" data-slot="catalogue-back"><span aria-hidden="true">←</span> {{ $t('cms.edit.structure') }}</button>
                    <span class="kruimel-slash" aria-hidden="true">/</span>
                    <span class="kruimel-hier" aria-current="location">{{ $t('cms.edit.catalogue') }}</span>
                </nav>
                <div class="opbouw-plek">
                    <span class="veld-hint"><strong>{{ $t('cms.edit.catalogue_comes_after') }}</strong> <span data-slot="catalogue-place"></span></span>
                    <button type="button" class="tekstlink klein" data-slot="catalogue-other">{{ $t('cms.edit.catalogue_other_place') }}</button>
                </div>
                <div class="veld" data-slot="catalogue-search-field" hidden>
                    <label for="opbouw-zoek">{{ $t('cms.edit.catalogue_search') }}</label>
                    <input type="search" id="opbouw-zoek" data-slot="catalogue-search" placeholder="{{ $t('cms.edit.catalogue_search_placeholder') }}" autocomplete="off">
                </div>
                {{-- What a search found, or that it found nothing: one live region, so both are read out. --}}
                <div class="soortresultaat" role="status" data-slot="catalogue-result">
                    <p class="veld-hint" data-slot="catalogue-found" hidden></p>
                    <div class="melding let" data-slot="catalogue-none" hidden>
                        <span class="bol let" aria-hidden="true"></span>
                        <span class="melding-tekst soortmelding">
                            <span><span data-slot="catalogue-none-text"></span> <span data-slot="catalogue-none-try"></span></span>
                            <button type="button" class="tekstlink klein" data-slot="catalogue-clear">{{ $t('cms.edit.catalogue_clear') }}</button>
                        </span>
                    </div>
                </div>
                {{-- From 20 strip types in 4 categories: a row that jumps to a category (design 21.9). --}}
                <div class="soortsprong" role="group" aria-label="{{ $t('cms.edit.catalogue_jump') }}" data-slot="catalogue-jump" hidden></div>
                <div class="soorten" role="group" aria-label="{{ $t('cms.edit.catalogue_types') }}" data-slot="catalogue-types"></div>
                <p class="veld-hint">{{ $t('cms.edit.catalogue_hint') }}</p>
                <button type="button" class="tekstlink klein opbouw-annuleren" data-slot="catalogue-cancel">{{ $t('cms.edit.catalogue_cancel') }}</button>
                <p class="opbouw-status" role="status" data-slot="catalogue-status"></p>
            </div>
            @if ($headingLevels)
                {{--
                    The headings of the page as the frame shows them (design 11.21–11.22): edit.js reads them from the site,
                    headings.js fills in the signals and the list.
                --}}
                <div class="opbouw-deel" id="paneel-koppen" role="tabpanel" aria-labelledby="paneel-tab-koppen" data-slot="headings" hidden>
                    <div class="kopsignalen" data-slot="headings-signals"></div>
                    <div class="melding" role="status" data-slot="headings-fine" hidden><span class="bol goed" aria-hidden="true"></span><span class="melding-tekst"><strong>{{ $t('cms.edit.headings_fine_title') }}</strong> {{ $t('cms.edit.headings_fine_text') }}</span></div>
                    <p class="veld-hint" data-slot="headings-none" hidden>{{ $t('cms.edit.headings_none') }}</p>
                    <ol class="opbouw koppen" aria-label="{{ $t('cms.edit.headings_list') }}" data-slot="headings-list"></ol>
                    <p class="veld-hint">{{ $t('cms.edit.headings_hint') }}</p>
                </div>
            @endif
            {{-- panel.js builds the fields of the chosen strip from the templates below and saves them as the draft. --}}
            <form class="paneel" data-slot="form" aria-label="{{ $t('cms.edit.fields_label') }}" novalidate hidden>
                <div class="paneel-deel" data-slot="strip-view">
                    <div class="strook-nav">
                        <nav class="kruimel" aria-label="{{ $t('cms.edit.breadcrumb') }}">
                            <button type="button" class="actie klein" data-slot="structure-back"><span aria-hidden="true">←</span> <span data-slot="structure-back-name">{{ $t('cms.edit.structure') }}</span></button>
                            <span class="kruimel-slash" aria-hidden="true">/</span>
                            <span class="kruimel-hier" aria-current="location" data-slot="structure-crumb"></span>
                        </nav>
                        <span class="pijlknoppen">
                            <button type="button" class="pijlknop" data-slot="structure-up"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 19V5"/><path d="M6 11l6-6 6 6"/></svg></button>
                            <button type="button" class="pijlknop" data-slot="structure-down"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 5v14"/><path d="M6 13l6 6 6-6"/></svg></button>
                        </span>
                    </div>
                    <p class="opbouw-status" role="status" data-slot="structure-move-status"></p>
                    <div class="melding" data-slot="added-note" hidden><span class="bol" aria-hidden="true"></span><span data-slot="added-text"></span></div>
                    <div class="paneel-velden" data-slot="fields"></div>
                    <div class="schakelrij">
                        <label class="schakel-label" for="paneel-zichtbaar">{{ $t('cms.edit.visible') }}</label>
                        <input type="checkbox" class="schakel" role="switch" id="paneel-zichtbaar" data-slot="visible">
                    </div>
                </div>
                <div class="paneel-deel" data-slot="item-view" hidden>
                    <nav class="kruimel" aria-label="{{ $t('cms.edit.breadcrumb') }}">
                        <button type="button" class="actie klein" data-slot="back"><span aria-hidden="true">←</span> <span data-slot="crumb-strip"></span></button>
                        <span class="kruimel-slash" aria-hidden="true">/</span>
                        <span data-slot="crumb-list"></span>
                        <span class="kruimel-slash" aria-hidden="true">/</span>
                        <span class="kruimel-hier" aria-current="location" data-slot="crumb-item"></span>
                    </nav>
                    <p class="veld-hint" data-slot="item-position"></p>
                    <p class="veld-fout" data-slot="item-error" hidden></p>
                    <div class="paneel-velden" data-slot="item-fields"></div>
                    <div class="knoppen">
                        <button type="button" class="knop" data-slot="done">{{ $t('cms.edit.done') }}</button>
                        <button type="button" class="tekstlink" data-slot="remove">{{ $t('cms.edit.remove_item') }}</button>
                    </div>
                </div>
                <div class="paneel-voet">
                    <div class="knoppen" data-slot="save-row">
                        <button type="submit" class="knop" data-slot="save">{{ $t('cms.edit.save') }}</button>
                        <button type="button" class="tekstlink" data-slot="undo" disabled>{{ $t('cms.edit.undo') }}</button>
                    </div>
                    <p class="paneel-status" role="status" data-slot="status"></p>
                    <p class="veld-hint">{{ $t('cms.edit.note') }}</p>
                </div>
                <div class="strook-weg" data-slot="structure-remove">
                    <span class="veld-hint">{{ $t('cms.edit.remove_strip_text') }}</span>
                    <button type="button" class="tekstlink klein alarm" data-slot="structure-remove-strip">{{ $t('cms.edit.remove_strip') }}</button>
                </div>
            </form>
            {{-- The uploads of the side panel, also while the editor works on another strip; panel.js fills it in. --}}
            <div class="paneel-upload" data-slot="upload-status">
                <span class="paneel-upload-lijn" aria-hidden="true"><span data-slot="upload-status-line"></span></span>
                <span class="paneel-upload-ring" aria-hidden="true"></span>
                <span class="paneel-upload-teken goed" aria-hidden="true"><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M5 12l5 5L20 7"/></svg></span>
                <span class="paneel-upload-teken fout" aria-hidden="true"><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg></span>
                <span class="paneel-upload-tekst"><span role="status" data-slot="upload-status-text"></span><span aria-hidden="true" data-slot="upload-status-percent"></span> <button type="button" class="tekstlink" data-slot="upload-status-open" hidden>{{ $t('cms.edit.upload_status_open') }}</button><button type="button" class="tekstlink" data-slot="upload-status-undo" hidden>{{ $t('cms.edit.upload_status_undo') }}</button></span>
                <button type="button" class="paneel-upload-sluit" aria-label="{{ $t('cms.edit.upload_status_close') }}" data-slot="upload-status-close" hidden><span aria-hidden="true">×</span></button>
            </div>
            <p class="sr-only" aria-live="polite" data-slot="announce"></p>
            <p id="paneel-sleephint" hidden>{{ $t('cms.edit.drag_hint') }}</p>
        </aside>
    </div>
    {{-- In the shell, so its events reach it, and after the side panel, so the panel finds its own slots first. --}}
    @include('made-cms-package-launcher::cms.partials.media-picker', ['picker' => $picker])
    {{-- After the picker, so it opens above it after an upload there. --}}
    @include('made-cms-package-launcher::cms.partials.crop', ['crop' => $crop])
    {{--
        Long and rich text in a large window. panel.js hangs it in the field while it is open and moves the text, its
        hint and its error into it, so the field keeps hearing them: it saves, follows and refuses as in the side panel.
        Every button is a plain button, because the window stands in the form of the side panel while it is open.
    --}}
    <dialog class="vergroot" data-expand aria-modal="true" aria-labelledby="made-cms-vergroot-kop">
        <div class="kiezer-kop">
            <div class="kiezer-titel">
                <span class="eyebrow" data-slot="expand-place"></span>
                <h2 id="made-cms-vergroot-kop" data-slot="expand-title"></h2>
            </div>
            <button type="button" class="kiezer-sluit" aria-label="{{ $t('cms.edit.expand_close') }}" data-slot="expand-close"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
        </div>
        <div class="vergroot-romp" data-slot="expand-body"></div>
        <div class="kiezer-voet vergroot-voet">
            <button type="button" class="actie" data-slot="expand-done">{{ $t('cms.edit.done') }}</button>
        </div>
    </dialog>
    {{-- The picker of a link, which a Link field and the link of a button open with made-cms:choose-link. --}}
    @include('made-cms-package-launcher::cms.partials.link-picker', ['linkPicker' => $linkPicker])
</div>
@if ($whatsNew['panel'] !== null)
    {{-- Its links open the CMS in a new tab, so the editing stays where it is. --}}
    @include('made-cms-package-launcher::cms.partials.whats-new-panel', ['panel' => $whatsNew['panel'], 'editing' => true])
@endif
{{-- Cloned into a shadow root in the frame, so the site's css and the outlines never touch each other. --}}
<template data-overlay>
    <style>
        :host { all: initial; position: absolute; top: 0; left: 0; width: 0; height: 0; z-index: 2147483000; }
        .omlijning { position: absolute; box-sizing: border-box; margin: 0; padding: 0; border: 2px dashed rgb(110 127 120 / .55); border-radius: 12px; background: transparent; cursor: pointer; text-align: left; transition: border-color 120ms ease, background-color 120ms ease; }
        .omlijning:hover, .omlijning.actief { border-color: #be8a1c; border-style: solid; }
        .omlijning.actief { background: rgb(190 138 28 / .08); }
        .omlijning[hidden] { display: none; }
        .omlijning:focus-visible { outline: 2px solid #be8a1c; outline-offset: 2px; }
        .tab { position: absolute; top: -2px; left: -2px; display: flex; align-items: center; gap: 8px; padding: 5px 10px; border-radius: 12px 0 10px 0; background: #6e7f78; color: #f3f1e8; font: 700 12px/1.2 "Made CMS Nunito", Nunito, "Trebuchet MS", system-ui, sans-serif; white-space: nowrap; }
        .omlijning.actief .tab { background: #be8a1c; color: #0e2b26; }
        .telling { font-family: "Made CMS Instrument Sans", "Instrument Sans", "Segoe UI", system-ui, sans-serif; font-weight: 600; opacity: .85; }
        @media (prefers-reduced-motion: reduce) { .omlijning { transition: none; } }
    </style>
    <button type="button" class="omlijning"><span class="tab"><span class="naam"></span><span class="telling"></span></span></button>
</template>
{{-- The controls of the side panel, one per type of field. panel.js clones them and fills in the definition. --}}
<template data-field="text">
    <div class="veld">
        <label data-slot="label"></label>
        <input type="text" data-slot="input" autocomplete="off">
        <p class="veld-hint" data-slot="hint" hidden></p>
        <p class="veld-hint" data-slot="emphasis-hint" hidden>{{ $t('cms.edit.emphasis_hint') }}</p>
        <p class="veld-fout" data-slot="error" hidden></p>
    </div>
</template>
<template data-field="long_text">
    <div class="veld">
        <div class="veld-kop">
            <label data-slot="label"></label>
            <button type="button" class="veld-vergroot" aria-haspopup="dialog" data-slot="expand"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M14 4h6v6M10 20H4v-6M20 4l-6.5 6.5M4 20l6.5-6.5"/></svg> {{ $t('cms.edit.expand') }}</button>
        </div>
        <textarea rows="4" data-slot="input"></textarea>
        <p class="veld-hint" data-slot="hint" hidden></p>
        <p class="veld-fout" data-slot="error" hidden></p>
    </div>
</template>
<template data-field="rich_text">
    <div class="veld">
        <div class="veld-kop">
            <span class="veld-label" data-slot="label"></span>
            <button type="button" class="veld-vergroot" aria-haspopup="dialog" data-slot="expand"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M14 4h6v6M10 20H4v-6M20 4l-6.5 6.5M4 20l6.5-6.5"/></svg> {{ $t('cms.edit.expand') }}</button>
        </div>
        <div class="opmaak">
            <div class="opmaak-balk" role="toolbar" aria-label="{{ $t('cms.edit.toolbar') }}" data-slot="toolbar">
                {{-- The block the caret is in, for a field with sub-headings (design 11.18–11.19); its list opens below the toolbar. --}}
                <button type="button" class="niveau" aria-haspopup="listbox" aria-expanded="false" data-disabled-title="{{ $t('cms.edit.block_disabled') }}" data-slot="block" hidden><span data-slot="block-name"></span><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 9l6 6 6-6"/></svg></button>
                <button type="button" class="opmaak-knop" data-command="bold" aria-pressed="false" aria-label="{{ $t('cms.edit.bold') }}" title="{{ $t('cms.edit.bold') }}"><strong aria-hidden="true">B</strong></button>
                {{-- Emphasis is an em: the site decides how it looks, so the button tells it; panel.js points it at the explanation. --}}
                <button type="button" class="opmaak-knop" data-command="emphasis" aria-pressed="false" aria-label="{{ $t('cms.edit.emphasis') }}" title="{{ $t('cms.edit.emphasis_title') }}"><em aria-hidden="true">I</em><span class="sr-only" data-slot="emphasis-explained">{{ $t('cms.edit.emphasis_explained') }}</span></button>
                <button type="button" class="opmaak-knop" aria-haspopup="dialog" data-command="link" aria-pressed="false">{{ $t('cms.edit.link') }}</button>
                <button type="button" class="opmaak-knop" data-command="bullets" aria-pressed="false"><span aria-hidden="true">•</span> {{ $t('cms.edit.bullets') }}</button>
                <button type="button" class="opmaak-knop" data-command="numbers" aria-pressed="false"><span aria-hidden="true">1.</span> {{ $t('cms.edit.numbers') }}</button>
                <button type="button" class="opmaak-knop" data-command="table" aria-pressed="false" hidden><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18M3 15h18M10 4v16"/></svg> {{ $t('cms.edit.table') }}</button>
            </div>
            <ul class="niveaulijst" role="listbox" tabindex="-1" aria-label="{{ $t('cms.edit.blocks') }}" data-slot="blocks" hidden></ul>
            {{-- The buttons of a table, while the caret is in one; panel.js shows them. --}}
            <div class="opmaak-tabel" role="toolbar" aria-label="{{ $t('cms.edit.table_tools') }}" data-slot="table" hidden>
                <div class="opmaak-groep" role="group" aria-label="{{ $t('cms.edit.table_row') }}">
                    <span class="opmaak-groep-naam" aria-hidden="true">{{ $t('cms.edit.table_row') }}</span>
                    <button type="button" class="opmaak-knop" data-command="row-above" aria-label="{{ $t('cms.edit.table_row_above') }}" title="{{ $t('cms.edit.table_row_above') }}">{{ $t('cms.edit.table_above') }}</button>
                    <button type="button" class="opmaak-knop" data-command="row-below" aria-label="{{ $t('cms.edit.table_row_below') }}" title="{{ $t('cms.edit.table_row_below') }}">{{ $t('cms.edit.table_below') }}</button>
                    <button type="button" class="opmaak-knop" data-command="row-remove" aria-label="{{ $t('cms.edit.table_row_remove') }}" title="{{ $t('cms.edit.table_row_remove') }}">{{ $t('cms.edit.table_delete') }}</button>
                </div>
                <div class="opmaak-groep" role="group" aria-label="{{ $t('cms.edit.table_column') }}">
                    <span class="opmaak-groep-naam" aria-hidden="true">{{ $t('cms.edit.table_column') }}</span>
                    <button type="button" class="opmaak-knop" data-command="column-left" aria-label="{{ $t('cms.edit.table_column_left') }}" title="{{ $t('cms.edit.table_column_left') }}">{{ $t('cms.edit.table_left') }}</button>
                    <button type="button" class="opmaak-knop" data-command="column-right" aria-label="{{ $t('cms.edit.table_column_right') }}" title="{{ $t('cms.edit.table_column_right') }}">{{ $t('cms.edit.table_right') }}</button>
                    <button type="button" class="opmaak-knop" data-command="column-remove" aria-label="{{ $t('cms.edit.table_column_remove') }}" title="{{ $t('cms.edit.table_column_remove') }}">{{ $t('cms.edit.table_delete') }}</button>
                </div>
                <div class="opmaak-groep">
                    <button type="button" class="opmaak-knop" data-command="header" aria-pressed="false">{{ $t('cms.edit.table_header') }}</button>
                    <button type="button" class="opmaak-knop" data-command="table-remove">{{ $t('cms.edit.table_remove') }}</button>
                </div>
            </div>
            {{-- Where the link under the caret goes, and the buttons that change it; the picker of a link chooses. --}}
            <div class="opmaak-link" role="group" data-slot="link" hidden>
                <span class="linkicoon" aria-hidden="true" data-slot="link-icon">@include('made-cms-package-launcher::cms.partials.link-icons')</span>
                <span class="linkknop-tekst">
                    <span class="linkknop-titel" data-slot="link-title"></span>
                    <span class="linkknop-sub" data-slot="link-sub"></span>
                </span>
                <span class="opmaak-groep">
                    <button type="button" class="opmaak-knop" aria-haspopup="dialog" data-command="link-change" aria-label="{{ $t('cms.edit.link_change') }}" title="{{ $t('cms.edit.link_change') }}">{{ $t('cms.edit.link_picker.change') }}</button>
                    <button type="button" class="opmaak-knop" data-command="link-remove" aria-label="{{ $t('cms.edit.link_remove') }}" title="{{ $t('cms.edit.link_remove') }}">{{ $t('cms.edit.link_delete') }}</button>
                </span>
            </div>
            <div class="opmaak-tekst" contenteditable="true" role="textbox" aria-multiline="true" data-slot="input"></div>
        </div>
        <p class="veld-hint" data-slot="hint" hidden></p>
        <p class="veld-fout" data-slot="error" hidden></p>
    </div>
</template>
{{--
    A Link field (design 11.3): a button that says where the link goes and opens the picker of a link, the line how it
    opens, and a button that takes the link away. The panel fills it in from what the server says of the destination.
--}}
<template data-field="link">
    <div class="veld linkveld">
        <span class="veld-label" data-slot="label"></span>
        <div class="linkveld-rij">
            <button type="button" class="linkknop" aria-haspopup="dialog" data-slot="input">
                <span class="linkicoon" aria-hidden="true" data-slot="link-icon">@include('made-cms-package-launcher::cms.partials.link-icons')</span>
                <span class="linkknop-tekst">
                    <span class="linkknop-titel" data-slot="link-title"></span>
                    <span class="linkknop-sub" data-slot="link-sub"></span>
                </span>
                <span class="wijzig" aria-hidden="true" data-slot="link-change">{{ $t('cms.edit.link_picker.change') }}</span>
            </button>
            <button type="button" class="actie klein linkveld-weg" data-slot="link-clear" hidden><span aria-hidden="true">×</span></button>
        </div>
        <p class="veld-hint" data-slot="link-line" hidden></p>
        <p class="veld-hint" data-slot="hint" hidden></p>
        <p class="veld-fout" data-slot="error" hidden></p>
    </div>
</template>
<template data-field="button">
    <fieldset class="veld veldgroep">
        <legend class="veld-label" data-slot="label"></legend>
        <div class="veldgroep-delen" data-slot="parts"></div>
        <p class="veld-hint" data-slot="hint" hidden></p>
        <p class="veld-fout" data-slot="error" hidden></p>
    </fieldset>
</template>
{{--
    A heading: its name with its level next to it, and its text. Whoever opens Meta-overzicht chooses the level from the
    list below the name (design 11.18–11.19); anyone else sees the level as a label (11.20). The choice is only UI: the
    server keeps the level of a heading for an editor who does not choose it. A heading with styles has a second button,
    its style, which every editor chooses the same way: it changes how the heading looks, not what Google reads. The
    style has an error of its own. A heading with emphasis says below its text how to mark a word (emphasis-hint, as a
    text field does).
--}}
<template data-field="heading">
    <div class="veld kopveld">
        <div class="kopveld-keuze" data-slot="choice">
            <div class="kopveld-kop">
                <span class="veld-label" data-slot="label"></span>
                <span class="kopveld-pillen">
                    <button type="button" class="niveau" aria-haspopup="listbox" aria-expanded="false" data-slot="level"><span data-slot="level-name"></span><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 9l6 6 6-6"/></svg></button>
                    <span class="niveau vast" role="img" data-slot="level-fixed"></span>
                    <button type="button" class="niveau" aria-haspopup="listbox" aria-expanded="false" data-slot="style" hidden><span data-slot="style-name"></span><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 9l6 6 6-6"/></svg></button>
                </span>
            </div>
            <ul class="niveaulijst" role="listbox" tabindex="-1" data-slot="levels" hidden></ul>
            <p class="veld-fout" data-slot="error" hidden></p>
        </div>
        <div class="kopveld-opmaak" data-slot="style-choice">
            <ul class="niveaulijst" role="listbox" tabindex="-1" aria-label="{{ $t('cms.edit.styles') }}" data-slot="styles" hidden></ul>
            <p class="veld-fout" data-slot="error" hidden></p>
        </div>
        <div data-slot="parts"></div>
        <p class="veld-hint" data-slot="hint" hidden></p>
        <p class="veld-hint" data-slot="emphasis-hint" hidden>{{ $t('cms.edit.emphasis_hint') }}</p>
        <p class="veld-hint" data-slot="level-hint" data-choose="{{ $t('cms.edit.heading_hint') }}" data-item="{{ $t('cms.edit.heading_item_hint') }}" data-choose-style="{{ $t('cms.edit.heading_style_hint') }}" data-item-style="{{ $t('cms.edit.heading_style_item_hint') }}"></p>
        <p class="veld-fout" data-slot="error" hidden></p>
    </div>
</template>
<template data-part="level">
    <li class="niveauoptie" role="option" aria-selected="false"><span class="niveauoptie-naam" data-slot="level-label"></span><span class="niveauoptie-uitleg" data-slot="level-description"></span><span class="vink" aria-hidden="true"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M5 12l5 5L20 7"/></svg></span></li>
</template>
{{--
    An image of the media library, the media element (design 13.2, 13.3): the photo the field holds with its name, size,
    folder and alt text, that it holds none, or that its file left Media. "Kiezen uit media" opens the picker (the
    dialog media-picker in the shell), "Uploaden" the upload field below it (the part "upload"); the photo the editor
    chooses or uploads is the value of the field at once. "Bijsnijden" opens the crop step (the dialog media-crop) for a
    photo that has an original to cut from.
--}}
<template data-field="image">
    <div class="veld beeldveld" role="group">
        <div class="beeldveld-kop">
            <span class="veld-label" data-slot="label"></span>
            <span class="veld-hint" data-slot="hint" hidden></span>
        </div>
        <div class="beeldkaart" data-slot="image-card">
            <div class="beeldkaart-voorbeeld" data-slot="image-preview" hidden>
                <svg class="beeldkaart-icoon" width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3" y="5" width="18" height="14" rx="3"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-8 8"/></svg>
                <img alt="" data-slot="image-thumb">
                <span class="beeldkaart-ext" data-slot="image-extension"></span>
                <span class="beeldkaart-brandpunt" role="img" aria-label="{{ $t('cms.edit.image_focal') }}" data-slot="image-focal"></span>
                <span class="beeldkaart-stip" role="img" aria-label="{{ $t('cms.edit.image_no_alt') }}" data-slot="image-no-alt" hidden></span>
            </div>
            <div class="beeldkaart-tekst" data-slot="image-file" hidden>
                <span class="beeldkaart-naam" data-slot="image-name"></span>
                <span class="veld-hint" data-slot="image-meta"></span>
                <span class="veld-hint beeldkaart-alt" data-slot="image-alt"></span>
            </div>
            <span class="beeldkaart-leegicoon" aria-hidden="true" data-slot="image-none" hidden><svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" focusable="false"><rect x="3" y="5" width="18" height="14" rx="3"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-8 8"/></svg></span>
            <span class="beeldkaart-leegtitel" data-slot="image-empty" hidden>{{ $t('cms.edit.image_empty') }}</span>
            <span class="veld-hint" data-slot="image-empty-text" hidden>{{ $t('cms.edit.image_empty_text') }}</span>
            <span class="beeldkaart-weg-icoon" aria-hidden="true" data-slot="image-gone-icon" hidden><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" focusable="false"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="M4 6l16 12"/></svg></span>
            <span class="beeldkaart-weg-tekst" data-slot="image-gone" hidden>
                <span class="beeldkaart-leegtitel">{{ $t('cms.edit.image_gone') }}</span>
                <span class="veld-hint">{{ $t('cms.edit.image_gone_text') }}</span>
            </span>
            <div class="beeldkaart-acties">
                <button type="button" class="actie klein" aria-haspopup="dialog" data-slot="image-pick">{{ $t('cms.edit.image_pick') }}</button>
                <button type="button" class="actie klein" aria-expanded="false" data-slot="image-upload">{{ $t('cms.edit.image_upload') }}</button>
                <button type="button" class="actie klein" aria-haspopup="dialog" data-slot="image-crop" hidden>{{ $t('cms.edit.image_crop') }}</button>
                <button type="button" class="actie klein beeldkaart-weg" title="{{ $t('cms.edit.image_remove') }}" data-slot="image-remove" hidden><span aria-hidden="true">×</span></button>
            </div>
        </div>
        <div class="beeldveld-upload" data-slot="image-upload-area"></div>
        <p class="veld-fout" data-slot="error" hidden></p>
    </div>
</template>
{{--
    The upload field of an image (UploadField::image()), cloned once per field that uploads. upload.js starts it when it
    is on the page; "Annuleren" closes it while no photo is on its way.
--}}
<template data-part="upload">
    <div class="beeldveld-uploadveld">
        @include('made-cms-package-launcher::cms.partials.upload', ['upload' => $upload])
        <div class="beeldveld-uploadvoet">
            <span class="veld-hint" data-slot="image-upload-busy" hidden>{{ $t('cms.edit.image_upload_busy') }}</span>
            <button type="button" class="tekstlink klein" data-slot="image-upload-cancel">{{ $t('cms.edit.image_upload_cancel') }}</button>
        </div>
    </div>
</template>
{{--
    A document or a video of the media library, the media element of a file field: the file the field holds with its
    name, size, folder and description, that it holds none, that its file left Media, or that it is of a kind the field
    does not take. "Kiezen uit media" opens the picker in the stand of the field, "Uploaden" the upload field of its
    kinds below it (the part "upload-document", "upload-video" or "upload-file"); there is no crop.
--}}
<template data-field="file">
    <div class="veld beeldveld" role="group">
        <div class="beeldveld-kop">
            <span class="veld-label" data-slot="label"></span>
            <span class="veld-hint" data-slot="hint" hidden></span>
        </div>
        <div class="beeldkaart bestandkaart" data-kind="document" data-slot="file-card">
            <div class="beeldkaart-voorbeeld" data-slot="file-preview" hidden>
                <svg class="beeldkaart-icoon tegel-icoon-document" width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5"/><path d="M10 13h5"/><path d="M10 17h5"/></svg>
                <svg class="beeldkaart-icoon tegel-icoon-video" width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3" y="6" width="13" height="12" rx="2"/><path d="M16 10l5-3v10l-5-3z"/></svg>
                <span class="beeldkaart-ext" data-slot="file-extension"></span>
            </div>
            <div class="beeldkaart-tekst" data-slot="file-file" hidden>
                <span class="beeldkaart-naam" data-slot="file-name"></span>
                <span class="veld-hint" data-slot="file-meta"></span>
                <span class="veld-hint beeldkaart-alt" data-slot="file-alt"></span>
            </div>
            <span class="beeldkaart-leegicoon" aria-hidden="true" data-slot="file-none" hidden><svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5"/></svg></span>
            <span class="beeldkaart-leegtitel" data-slot="file-empty" hidden>{{ $t('cms.edit.file_empty') }}</span>
            <span class="veld-hint" data-slot="file-empty-text" hidden>{{ $t('cms.edit.file_empty_text') }}</span>
            <span class="beeldkaart-weg-icoon" aria-hidden="true" data-slot="file-gone-icon" hidden><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M7 3h7l5 5v13H7z"/><path d="M4 6l16 12"/></svg></span>
            <span class="beeldkaart-weg-tekst" data-slot="file-gone" hidden>
                <span class="beeldkaart-leegtitel">{{ $t('cms.edit.file_gone') }}</span>
                <span class="veld-hint">{{ $t('cms.edit.file_gone_text') }}</span>
            </span>
            <span class="beeldkaart-weg-tekst" data-slot="file-misfit" hidden>
                <span class="beeldkaart-leegtitel">{{ $t('cms.edit.file_misfit') }}</span>
                <span class="veld-hint" data-slot="file-misfit-text"></span>
            </span>
            <div class="beeldkaart-acties">
                <button type="button" class="actie klein" aria-haspopup="dialog" data-slot="file-pick">{{ $t('cms.edit.image_pick') }}</button>
                <button type="button" class="actie klein" aria-expanded="false" data-slot="file-upload">{{ $t('cms.edit.image_upload') }}</button>
                <button type="button" class="actie klein beeldkaart-weg" title="{{ $t('cms.edit.image_remove') }}" data-slot="file-remove" hidden><span aria-hidden="true">×</span></button>
            </div>
        </div>
        <div class="beeldveld-upload" data-slot="file-upload-area"></div>
        <p class="veld-fout" data-slot="error" hidden></p>
    </div>
</template>
{{--
    The upload field of a file field for each stand (UploadField::file()): a document, a video or either. The panel
    clones the one of its field; a stand whose kinds the library does not take has none, and its field only chooses.
    The foot has the slots of the part of an image, so the panel handles both alike.
--}}
@foreach ($uploadFiles as $mode => $field)
    <template data-part="upload-{{ $mode }}">
        <div class="beeldveld-uploadveld">
            @include('made-cms-package-launcher::cms.partials.upload', ['upload' => $field])
            <div class="beeldveld-uploadvoet">
                <span class="veld-hint" data-slot="image-upload-busy" hidden>{{ $t('cms.edit.file_upload_busy') }}</span>
                <button type="button" class="tekstlink klein" data-slot="image-upload-cancel">{{ $t('cms.edit.image_upload_cancel') }}</button>
            </div>
        </div>
    </template>
@endforeach
{{-- A number or amount with its units beside it. The pattern is the whole number the server takes; panel.js sends a
     value that does not match as it is typed, so the server says what is wrong with it. --}}
<template data-field="number">
    <div class="veld">
        <label data-slot="label"></label>
        <div class="getal">
            <span class="getal-eenheid" data-slot="prefix" hidden></span>
            <input type="text" inputmode="numeric" pattern="\s*[+\-]?[0-9]+\s*" data-slot="input" autocomplete="off" spellcheck="false">
            <span class="getal-eenheid" data-slot="suffix" hidden></span>
        </div>
        <p class="veld-hint" data-slot="hint" hidden></p>
        <p class="veld-fout" data-slot="error" hidden></p>
    </div>
</template>
<template data-field="money">
    <div class="veld">
        <label data-slot="label"></label>
        <div class="getal">
            <span class="getal-eenheid" data-slot="prefix" hidden></span>
            <input type="text" inputmode="decimal" data-slot="input" autocomplete="off" spellcheck="false">
            <span class="getal-eenheid" data-slot="suffix" hidden></span>
        </div>
        <p class="veld-hint" data-slot="hint" hidden></p>
        <p class="veld-fout" data-slot="error" hidden></p>
    </div>
</template>
<template data-field="choice">
    <div class="veld">
        <label data-slot="label"></label>
        <select data-slot="input"></select>
        <p class="veld-hint" data-slot="hint" hidden></p>
        <p class="veld-fout" data-slot="error" hidden></p>
    </div>
</template>
<template data-part="no-choice">
    <option value="">{{ $t('cms.edit.no_choice') }}</option>
</template>
<template data-field="items">
    <div class="veld lijstveld">
        <div class="lijstveld-kop">
            <span class="veld-label" data-slot="label"></span>
            <span class="veld-hint" data-slot="count"></span>
        </div>
        <ol class="lijstveld-rijen" data-slot="rows"></ol>
        <button type="button" class="actie klein lijst-toevoegen" data-slot="add"></button>
        <p class="veld-hint" data-slot="hint" hidden></p>
        <p class="veld-fout" data-slot="error" hidden></p>
    </div>
</template>
<template data-part="row">
    <li class="lijstrij">
        <button type="button" class="greep" data-slot="grip" aria-describedby="paneel-sleephint">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><circle cx="9" cy="6" r="1.8"/><circle cx="15" cy="6" r="1.8"/><circle cx="9" cy="12" r="1.8"/><circle cx="15" cy="12" r="1.8"/><circle cx="9" cy="18" r="1.8"/><circle cx="15" cy="18" r="1.8"/></svg>
        </button>
        <span class="lijstrij-tekst">
            <span class="lijstrij-titel"><span data-slot="title"></span><span class="lijstrij-nieuw" data-slot="fresh" hidden>{{ $t('cms.edit.fresh') }}</span></span>
            <span class="lijstrij-sub" data-slot="sub"></span>
            <span class="lijstrij-fout" data-slot="error" hidden>{{ $t('cms.edit.panel_texts.item_error') }}</span>
        </span>
        <button type="button" class="actie klein" data-slot="edit">{{ $t('cms.edit.edit_item') }}</button>
    </li>
</template>
{{-- The parts of the opbouw. structure.js clones them and fills in the strips of the page. --}}
<template data-part="insert">
    <li class="invoeg"><button type="button" class="invoegknop" data-slot="row-insert">{{ $t('cms.edit.structure_insert') }}</button></li>
</template>
<template data-part="strip-row">
    <li class="strookrij">
        <button type="button" class="greep" data-slot="row-grip" aria-describedby="opbouw-greephint">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><circle cx="9" cy="6" r="1.8"/><circle cx="15" cy="6" r="1.8"/><circle cx="9" cy="12" r="1.8"/><circle cx="15" cy="12" r="1.8"/><circle cx="9" cy="18" r="1.8"/><circle cx="15" cy="18" r="1.8"/></svg>
        </button>
        <span class="lijstrij-tekst">
            <span class="strookrij-naam"><span class="lijstrij-titel" data-slot="row-name"></span><span class="pil" data-slot="row-hidden" hidden>{{ $t('cms.edit.hidden') }}</span></span>
            <span class="lijstrij-sub" data-slot="row-sub"></span>
        </span>
        <button type="button" class="actie klein" data-slot="row-edit">{{ $t('cms.edit.edit_strip') }}</button>
    </li>
</template>
<template data-part="unknown-row">
    <li class="strookrij onbekend">
        <span class="strookrij-icoon" aria-hidden="true"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><circle cx="12" cy="12" r="9"/><path d="M12 8v5"/><path d="M12 16h.01"/></svg></span>
        <span class="lijstrij-tekst">
            <span class="strookrij-naam"><span class="lijstrij-titel" data-slot="row-name"></span><span class="pil let-op">{{ $t('cms.edit.not_on_site') }}</span></span>
            <span class="lijstrij-sub" data-slot="row-sub"></span>
        </span>
        <button type="button" class="actie klein" data-slot="row-remove">{{ $t('cms.edit.remove_unknown') }}</button>
    </li>
</template>
<template data-part="unknown-note">
    <li class="strookrij-uitleg veld-hint" data-slot="row-note"></li>
</template>
<template data-part="placeholder">
    <li class="plaats" aria-hidden="true"></li>
</template>
<template data-part="notice">
    <div class="melding"><span class="bol" aria-hidden="true"></span><span class="melding-tekst" data-slot="notice-text"></span><button type="button" class="tekstlink klein" data-slot="notice-undo">{{ $t('cms.edit.undo') }}</button></div>
</template>
@if ($headingLevels)
    {{-- The parts of the overview of the headings. headings.js clones them for every heading and signal. --}}
    <template data-part="heading-row">
        <li class="kopitem"><button type="button" class="koprij" data-slot="headings-open"><span class="kopbadge" data-slot="headings-level"></span><span class="tekst" data-slot="headings-text"></span><span class="kopopmaak" data-slot="headings-style" hidden></span><span class="bron" data-slot="headings-source"></span></button></li>
    </template>
    <template data-part="heading-fixed">
        <li class="kopitem"><span class="koprij vast"><span class="kopbadge" data-slot="headings-level"></span><span class="tekst" data-slot="headings-text"></span><span class="kopopmaak" data-slot="headings-style" hidden></span><span class="bron" data-slot="headings-source"></span></span></li>
    </template>
    <template data-part="heading-signal">
        <div class="kopsignaal"><span class="bol" aria-hidden="true"></span><span class="kopsignaal-tekst"><span class="kopsignaal-titel" data-slot="headings-signal-title"></span><span class="veld-hint" data-slot="headings-signal-meta"></span></span><button type="button" class="tekstlink klein" data-slot="headings-signal-action" hidden></button></div>
    </template>
@endif
{{-- A strip type in the catalogue; its picture is a sign to recognise it by, the text of the button is its name. --}}
<template data-part="type">
    <button type="button" class="soortkaart">
        <span class="soortkaart-beeld" aria-hidden="true" data-slot="type-preview"><img alt="" loading="lazy" decoding="async"></span>
        <span class="soortkaart-tekst">
            <span class="soortkaart-kop"><span class="soortkaart-naam" data-slot="type-name"></span><span class="veld-hint" data-slot="type-fields"></span></span>
            <span class="veld-hint" data-slot="type-description"></span>
        </span>
    </button>
</template>
<template data-part="type-group">
    <section class="soortgroep">
        <h3 class="soortkop" tabindex="-1" data-slot="group-heading"><span data-slot="group-name"></span> <span class="soortkop-aantal" data-slot="group-count"></span></h3>
        <div class="soorten" data-slot="group-types"></div>
    </section>
</template>
<template data-part="type-jump">
    <button type="button" class="soortchip"></button>
</template>
<script type="application/json" data-config>@json($config)</script>
<script type="module" src="{{ $editScript }}"@if ($nonce) nonce="{{ $nonce }}"@endif></script>
<script type="module" src="{{ $panelScript }}"@if ($nonce) nonce="{{ $nonce }}"@endif></script>
<script type="module" src="{{ $linkPickerScript }}"@if ($nonce) nonce="{{ $nonce }}"@endif></script>
<script type="module" src="{{ $barScript }}"@if ($nonce) nonce="{{ $nonce }}"@endif></script>
<script type="module" src="{{ $accountScript }}"@if ($nonce) nonce="{{ $nonce }}"@endif></script>
<script type="module" src="{{ $structureScript }}"@if ($nonce) nonce="{{ $nonce }}"@endif></script>
<script type="module" src="{{ $uploadScript }}"@if ($nonce) nonce="{{ $nonce }}"@endif></script>
<script type="module" src="{{ $picker['browser']['script'] }}"@if ($nonce) nonce="{{ $nonce }}"@endif></script>
<script type="module" src="{{ $crop['script'] }}"@if ($nonce) nonce="{{ $nonce }}"@endif></script>
@if ($headingsScript !== null)
    <script type="module" src="{{ $headingsScript }}"@if ($nonce) nonce="{{ $nonce }}"@endif></script>
@endif
@if ($whatsNew['panel'] !== null)
    <script type="module" src="{{ $whatsNew['panel']['script'] }}"@if ($nonce) nonce="{{ $nonce }}"@endif></script>
@endif
</body>
</html>
