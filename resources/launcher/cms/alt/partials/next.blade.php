{{-- The images that come next in the round (design 9.2), each a link that opens it. --}}
<section class="althierna" aria-labelledby="made-cms-alt-hierna">
    <div class="althierna-kop">
        <h2 id="made-cms-alt-hierna">{{ $t('alt.next.heading') }}</h2>
        <span class="sectienoot">{{ $next['left'] }}</span>
    </div>
    <ul class="althierna-lijst" role="list">
        @foreach ($next['items'] as $item)
            <li>
                <a class="altmini" href="{{ $item['url'] }}">
                    @include('made-cms-package-launcher::cms.alt.partials.thumb', ['thumb' => $item['thumb']])
                    <span class="altmini-naam">{{ $item['name'] }}</span>
                    <span class="altmini-waar">{{ $item['page'] }}</span>
                </a>
            </li>
        @endforeach
    </ul>
</section>
