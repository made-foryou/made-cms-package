{{--
    A row of a list on the pages screen. In the tree (the block of the main menu, or the part a search or filter shows)
    with the arrow that collapses the pages under it; in the list of another menu flat, with its grip, its buttons and
    "Uit het menu"; in the pages in no menu flat without moving. pages.js reads its data attributes.

    Its tags stand between the name and what still needs doing, with a window that saves them: a plain form with the
    tags of the page ticked and a field for a name, which works without a script. pages.js fills it with every tag
    from template[data-tag-options] and searches it while the editor types.
--}}
@php
    $arrows = [
        'up' => '<path d="M12 19V5"/><path d="M6 11l6-6 6 6"/>',
        'down' => '<path d="M12 5v14"/><path d="M6 13l6 6 6-6"/>',
        'indent' => '<path d="M6 5v8a3 3 0 0 0 3 3h10"/><path d="M15 12l4 4-4 4"/>',
        'outdent' => '<path d="M19 12H5"/><path d="M11 6l-6 6 6 6"/>',
    ];
    $tags = $row['tags'];
    $tagErrors = $errors->getBag($tags['errors']);
    $tagError = $tagErrors->first('new_tag') ?: ($tagErrors->first('tags') ?: null);
@endphp
<li @class(['boomrij', 'concept' => ! $row['live'], 'ouder' => ! $row['match']])@if ($row['depth'] > 0) data-diepte="{{ min($row['depth'], 4) }}"@endif data-page="{{ $row['id'] }}" id="{{ $row['rowId'] }}" data-parent="{{ $row['parentId'] }}"@if ($row['hidden']) hidden=""@endif data-depth="{{ $row['depth'] }}"@if ($row['home']) data-home=""@elseif ($row['moveUrl'] !== null) data-move="{{ $row['moveUrl'] }}"@endif>
    @if ($row['grip'])
        <span class="greep" aria-hidden="true"><svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" focusable="false"><circle cx="9" cy="6" r="1.8"/><circle cx="15" cy="6" r="1.8"/><circle cx="9" cy="12" r="1.8"/><circle cx="15" cy="12" r="1.8"/><circle cx="9" cy="18" r="1.8"/><circle cx="15" cy="18" r="1.8"/></svg></span>
    @elseif ($row['tree'])
        <span class="greep-plek" aria-hidden="true"></span>
    @endif
    @if ($row['tree'])
        {{-- pages.js shows the button and keeps what an editor opened; the server only gives the start. --}}
        <span class="boomrij-klap">@if ($row['parent'])<button type="button" class="boomklap" data-tree-toggle aria-expanded="{{ $row['collapsed'] ? 'false' : 'true' }}" aria-label="{{ $row['collapsed'] ? $row['expand'] : $row['collapse'] }}" data-label-expand="{{ $row['expand'] }}" data-label-collapse="{{ $row['collapse'] }}" hidden><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M9 6l6 6-6 6"/></svg></button>@elseif ($row['depth'] > 0)<span class="boomrij-slash" aria-hidden="true">/</span>@endif</span>
    @endif
    <span class="boomrij-tekst">
        <span class="boomrij-regel">
            <a class="boomrij-naam" href="{{ $row['showUrl'] }}">{{ $row['title'] }}</a>
            @if ($row['below'] !== null)
                <span class="boomrij-eronder">{{ $row['below'] }}</span>
            @endif
        </span>
        <span class="boomrij-regel">
            <span class="boomrij-pad"@if ($row['shortPath'] !== $row['path']) title="{{ $row['path'] }}"@endif>{{ $row['shortPath'] ?? '–' }}</span>
            @if ($row['menuNote'] !== null)
                <span class="boomrij-menus"><span aria-hidden="true">· </span>{{ $row['menuNote'] }}</span>
            @endif
            @if ($row['attentionBelow'] !== null)
                <span class="boomrij-aandacht-eronder"><span class="boomrij-stip" aria-hidden="true"></span>{{ $row['attentionBelow'] }}</span>
            @endif
        </span>
    </span>
    <span class="boomrij-tags">
        @foreach ($tags['shown'] as $tag)<span class="boomrij-tag">{{ $tag }}</span>@endforeach
        @if ($tags['more'] > 0)<span class="boomrij-tagmeer">+{{ $tags['more'] }}<span class="sr-only"> {{ $tags['moreText'] }}</span></span>@endif
        <details class="tagkeuze"@if ($tagError !== null) open @endif data-tag-picker>
            <summary class="tagplus" aria-label="{{ $tags['label'] }}">{{ $tags['add'] }}</summary>
            <div class="tagkeuze-paneel">
                <form class="tagkeuze-formulier" method="post" action="{{ $tags['url'] }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="block" value="{{ $tags['block'] }}">
                    @if ($search !== '')
                        <input type="hidden" name="q" value="{{ $search }}">
                    @endif
                    @if ($filter !== 'all')
                        <input type="hidden" name="filter" value="{{ $filter }}">
                    @endif
                    <p class="tagkeuze-kop" id="{{ $tags['field'] }}-kop">{{ $tags['label'] }}</p>
                    <div @class(['veld', 'fout' => $tagError !== null])>
                        <label class="sr-only" for="{{ $tags['field'] }}">{{ $t('pages.tags.search') }}</label>
                        <input id="{{ $tags['field'] }}" type="text" name="new_tag" value="{{ $tagError !== null ? old('new_tag') : '' }}" autocomplete="off" placeholder="{{ $t('pages.tags.search') }}" data-tag-search @if ($tagError !== null) aria-invalid="true" aria-describedby="{{ $tags['field'] }}-fout" @endif>
                        @if ($tagError !== null)
                            <p class="veld-fout" id="{{ $tags['field'] }}-fout" role="alert">{{ $tagError }}</p>
                        @endif
                    </div>
                    <div class="tagkeuze-lijst" role="group" aria-labelledby="{{ $tags['field'] }}-kop" data-tag-options>
                        @foreach ($tags['ticked'] as $tag)
                            <label class="tagkeuze-optie" data-tag-name="{{ $tag['search'] }}"><input type="checkbox" name="tags[]" value="{{ $tag['id'] }}" checked><span class="tagkeuze-naam">{{ $tag['name'] }}</span></label>
                        @endforeach
                    </div>
                    {{-- The first button of the form, so Enter in the field makes the name a tag; Klaar only saves the ticks. --}}
                    <button type="submit" class="tagkeuze-maak" name="make" value="1" data-tag-make>{{ $tagMake }}</button>
                    <div class="tagkeuze-voet">
                        <span class="tagkeuze-uitleg">{{ $t('pages.tags.only_here') }}</span>
                        <button type="submit" class="knop klein">{{ $t('pages.tags.done') }}</button>
                    </div>
                </form>
            </div>
        </details>
    </span>
    <span class="boomrij-meta">
        <span class="boomrij-noot">@if ($row['attention'])<span class="boomrij-stip" aria-hidden="true"></span><span class="sr-only">{{ $t('pages.index.attention') }} </span>@endif{{ $row['note'] }}</span>
        <span class="boomrij-datum"><span class="sr-only">{{ $t('pages.index.modified') }} </span>{{ $row['modified'] }}</span>
    </span>
    <span class="status{{ $row['state'] === 'live' ? ' live' : '' }}">{{ $t('pages.state.'.$row['state']) }}</span>
    <span class="boomrij-acties">
        @if ($row['moves'] !== [])
            <span class="boomrij-verplaats" role="group" aria-label="{{ $row['moves']['label'] }}">
                @foreach ($row['moves']['buttons'] as $button)
                    <button type="button" class="verplaatsknop" data-move-to="{{ $button['to'] }}" aria-label="{{ $button['label'] }}"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{!! $arrows[$button['to']] !!}</svg></button>
                @endforeach
            </span>
        @endif
        @if ($row['removeUrl'] !== null)
            <form class="boomrij-uit" method="post" action="{{ $row['removeUrl'] }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="actie klein" aria-label="{{ $row['removeLabel'] }}">{{ $row['remove'] }}</button>
            </form>
        @endif
        <a class="actie klein met-icoon" href="{{ $row['editUrl'] }}" aria-label="{{ $t('pages.index.edit_label', ['title' => $row['title']]) }}">{{ $t('pages.index.edit') }}<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M7 17L17 7"/><path d="M9 7h8v8"/></svg></a>
    </span>
</li>
