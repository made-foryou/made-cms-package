{{--
    The breadcrumb strip of the fixtures: the pages above from withPage(), the page it is on from $page.
--}}
<section data-cms-strip="{{ $strip->id }}">
    <nav aria-label="Kruimelpad">
        @foreach ($strip->kruimelpad as $schakel)
            <a href="{{ $schakel['href'] }}">{{ $schakel['titel'] }}</a> ›
        @endforeach
        <span aria-current="page">{{ $page->title }}</span>
    </nav>

    <x-made-cms::heading :heading="$strip->kop" field="kop" />
</section>
