{{-- An article in a list of the news screen (design 1.1): its photo small, its title, whether it is featured, its category (a link that filters on it) and its short address, what asks attention or how it stands, when it appeared or changed and by whom, its pill, the star that features it and Bewerken. The star carries the search, so the list comes back as it was. --}}
<li @class(['boomrij', 'berichtrij', 'concept' => ! $row['live']]) id="{{ $row['rowId'] }}" data-page="{{ $row['id'] }}">
    <span @class(['berichtrij-beeld', 'leeg' => $row['thumb'] === null]) aria-hidden="true">
        @if ($row['thumb'] !== null)
            <img src="{{ $row['thumb'] }}" alt="" loading="lazy" decoding="async">
        @else
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" focusable="false"><rect x="3" y="5" width="18" height="14" rx="3"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-8 8"/></svg>
        @endif
    </span>
    <span class="boomrij-tekst">
        <span class="boomrij-regel">
            <a class="boomrij-naam" id="{{ $row['titleId'] }}" href="{{ $row['titleUrl'] }}">{{ $row['title'] }}</a>
        </span>
        <span class="boomrij-regel">
            @if ($row['featuredLabel'] !== null)<span class="berichtrij-uit">{{ $row['featuredLabel'] }}</span>@endif
            @if ($row['category'] !== null)<a @class(['boomrij-tag', 'aan' => $row['category']['on']]) id="{{ $row['category']['id'] }}" href="{{ $row['category']['url'] }}" title="{{ $row['category']['title'] }}" data-filter-link>{{ $row['category']['name'] }}</a>@endif
            <span class="boomrij-pad"@if ($row['path'] !== null) title="{{ $row['path'] }}"@endif>{{ $row['shortPath'] ?? '–' }}</span>
        </span>
    </span>
    <span class="boomrij-meta">
        <span class="boomrij-noot">@if ($row['attention'])<span class="boomrij-stip" aria-hidden="true"></span><span class="sr-only">{{ $t('pages.index.attention') }} </span>@endif{{ $row['note'] }}</span>
        <span class="boomrij-datum"><span class="sr-only">{{ $t('news.index.when') }} </span>{{ $row['when'] }}</span>
    </span>
    <span @class(['status', 'live' => $row['state'] === 'live', 'gepland' => $row['state'] === 'planned'])>{{ $row['stateLabel'] }}</span>
    <span class="boomrij-acties">
        <form class="berichtrij-uitlichten" method="post" action="{{ $row['starUrl'] }}">
            @csrf
            <input type="hidden" name="featured" value="{{ $row['starValue'] }}">
            @foreach ($carried as $field)
                <input type="hidden" name="{{ $field['name'] }}" value="{{ $field['value'] }}">
            @endforeach
            <button type="submit" @class(['berichtrij-ster', 'aan' => $row['featured']]) aria-pressed="{{ $row['featured'] ? 'true' : 'false' }}" aria-label="{{ $row['starLabel'] }}" title="{{ $row['starTitle'] }}"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 3.6l2.6 5.3 5.8.8-4.2 4.1 1 5.8-5.2-2.7-5.2 2.7 1-5.8-4.2-4.1 5.8-.8z"/></svg></button>
        </form>
        <a class="actie klein met-icoon" href="{{ $row['editUrl'] }}" aria-label="{{ $row['editLabel'] }}">{{ $t('pages.index.edit') }}<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M7 17L17 7"/><path d="M9 7h8v8"/></svg></a>
    </span>
</li>
