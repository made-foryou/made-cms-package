{{--
    The summary of an article (design 5.3 and 3.1): one or two sentences for the list of the site, with a counter that
    cms.js keeps up to date against the limit of the server (ArticleSummary::maxLength()).
--}}
@php
    $summaryLength = mb_strlen(trim((string) preg_replace('/\s+/u', ' ', $summary)));
    $count = static fn (string $key): string => $t('news.new.listing.'.$key, ['count' => ':count', 'limit' => ':limit']);
    $counted = static fn (string $key): string => $t('news.new.listing.'.$key, ['count' => $summaryLength, 'limit' => $summaryLimit]);
@endphp
<div @class(['veld', 'fout' => $errors->has('summary')])>
    <label for="made-cms-summary">{{ $t('news.new.listing.summary') }}</label>
    <textarea id="made-cms-summary" name="summary" rows="5" placeholder="{{ $t('news.new.listing.summary_placeholder') }}" aria-describedby="made-cms-summary-teller{{ $errors->has('summary') ? ' made-cms-summary-fout' : '' }}"@error('summary') aria-invalid="true"@enderror>{{ $summary }}</textarea>
    <p @class(['veld-hint', 'veld-teller', 'te-lang' => $summaryLength > $summaryLimit]) id="made-cms-summary-teller" data-teller="summary" data-limit="{{ $summaryLimit }}" data-tekst="{{ $count('count') }}" data-tekst-leeg="{{ $count('count_empty') }}" data-tekst-lang="{{ $count('count_long') }}">{{ $summaryLength === 0 ? $counted('count_empty') : ($summaryLength > $summaryLimit ? $counted('count_long') : $counted('count')) }}</p>
    @error('summary')
        <p class="veld-fout" id="made-cms-summary-fout">{{ $message }}</p>
    @enderror
</div>
