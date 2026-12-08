{{-- A list of the search of the pages screen (design 5.3) or the news screen: a window of options to tick, sent as {{ $list['key'] }}[]. Without a script Klaar sends the form; pages.js shows the list of every tick and lets Klaar only close it. Its button looks chosen while an option is ticked (css :has); its foot links to where its options are managed, or explains them. --}}
<details class="filterkeuze" data-filter-popover="{{ $list['key'] }}">
    <summary class="filter"><span data-swap="filter-label-{{ $list['key'] }}">{{ $list['label'] }}</span><svg class="filter-pijl" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 9l6 6 6-6"/></svg></summary>
    <div class="tagkeuze-paneel filterkeuze-paneel">
        <div class="tagkeuze-lijst" role="group" aria-label="{{ $list['title'] }}">
            @foreach ($list['options'] as $option)
                <label class="tagkeuze-optie"><input type="checkbox" id="{{ $option['id'] }}" name="{{ $list['key'] }}[]" value="{{ $option['value'] }}"{!! $option['on'] ? ' checked' : '' !!}><span class="tagkeuze-naam">{{ $option['name'] }}</span><span class="tagkeuze-aantal">{{ $option['count'] }}<span class="sr-only"> {{ $option['pages'] }}</span></span></label>
            @endforeach
        </div>
        <div class="tagkeuze-voet">
            @if ($list['manage'] !== null)
                <a class="tekstlink klein" href="{{ $list['manage']['url'] }}">{{ $list['manage']['label'] }}</a>
            @elseif ($list['note'] !== null)
                <span class="tagkeuze-uitleg">{{ $list['note'] }}</span>
            @endif
            <button type="submit" class="knop klein" data-filter-done>{{ $t('pages.filters.done') }}</button>
        </div>
    </div>
</details>
