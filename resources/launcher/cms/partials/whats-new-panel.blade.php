{{--
    The panel of Wat is er nieuw (design 1.2), beside a page that links to it: $panel from Http\Cms\Shell. whats-new.js
    opens it as a modal dialog from every link with data-whats-new-open and notes the version as seen when it opens; the
    head, the versions and the foot fill the dialog, so a click on the dialog itself is a click beside it. data-return
    names where the focus goes once the link that opened it went with the news: the title of a screen, or the bar of the
    edit shell ($editing, design 3.2), where every link opens the CMS in a new tab so the editing stays where it is.
--}}
@php
    $editing ??= false;
@endphp
<dialog class="nieuwpaneel" data-whats-new aria-modal="true" aria-labelledby="made-cms-nieuw-titel" data-return="{{ $editing ? 'made-cms-balk' : 'made-cms-titel' }}" data-config="{{ json_encode($panel['config'], JSON_THROW_ON_ERROR) }}">
    <div class="nieuwpaneel-kop">
        <div class="nieuwpaneel-titel">
            <p class="eyebrow">{{ $t('whats_new.eyebrow') }}</p>
            <h2 id="made-cms-nieuw-titel">{{ $t('whats_new.title') }}</h2>
        </div>
        <button type="button" class="nieuw-sluit" aria-label="{{ $t('whats_new.panel.close') }}" data-whats-new-close><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
    </div>
    <div class="nieuwpaneel-inhoud">
        @include('made-cms-package-launcher::cms.partials.releases', ['cards' => $panel['cards'], 'form' => 'paneel', 'editing' => $editing])
    </div>
    <div class="nieuwpaneel-voet">
        @if ($editing)
            <a href="{{ $whatsNew['url'] }}" target="_blank" rel="noopener">{{ $t('whats_new.panel.all') }}<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M7 17L17 7"/><path d="M9 7h8v8"/></svg><span class="sr-only"> {{ $t('whats_new.panel.new_tab') }}</span></a>
            <p>{{ $t('whats_new.panel.kept') }}</p>
        @else
            <a href="{{ $whatsNew['url'] }}">{{ $t('whats_new.panel.all') }}</a>
            @if ($helpUrl !== null)
                <a href="{{ $helpUrl }}">{{ $t('whats_new.help_link') }}</a>
            @endif
        @endif
    </div>
</dialog>
