{{--
    The hero strip of the workbench: data-cms-strip on the root is required, data-cms-field per field is optional. The
    anchor as the id on the root lets a link go to this strip.
    A field sits on the element that holds only its text; in data-cms-items every direct child is one item.
    A heading is printed as the element of its level, so its look hangs on a class, never on h2. The label and the
    heading have emphasis: the words between asterisks are an <em>.
    An image is {url, alt, width, height, focal, variants, srcset} or null; the focal point is the place
    object-position keeps in view, and the srcset offers a phone a narrower size, with sizes the site's own.
    A button is {text, link} or null; <x-made-cms::link> prints the link with its target and rel.
    The breadcrumb comes from withPage(): the pages above, from the top down; the page itself is $page.
--}}
<section data-cms-strip="{{ $strip->id }}" id="{{ $strip->anchor }}">
    @if ($strip->kruimelpad)
        <nav aria-label="Kruimelpad" class="kruimelpad">
            @foreach ($strip->kruimelpad as $schakel)
                @if ($schakel['href'])
                    <a href="{{ $schakel['href'] }}">{{ $schakel['titel'] }}</a>
                @else
                    <span>{{ $schakel['titel'] }}</span>
                @endif
                <span aria-hidden="true">›</span>
            @endforeach
            <span aria-current="page">{{ $page->title }}</span>
        </nav>
    @endif

    @if ($strip->label)
        <p><small data-cms-field="label"><x-made-cms::emphasis :text="$strip->label" /></small></p>
    @endif

    <x-made-cms::heading :heading="$strip->kop" field="kop" emphasis class="hero__kop" />

    @if ($strip->intro)
        <div data-cms-field="intro">{!! $strip->intro !!}</div>
    @endif

    @if ($strip->foto)
        <img
            src="{{ $strip->foto['url'] }}"
            alt="{{ $strip->foto['alt'] }}"
            @if ($strip->foto['srcset']) srcset="{{ $strip->foto['srcset'] }}" sizes="(max-width: 720px) 100vw, 720px" @endif
            @if ($strip->foto['width']) width="{{ $strip->foto['width'] }}" height="{{ $strip->foto['height'] }}" @endif
            style="max-width: 100%; height: auto; object-fit: cover; object-position: {{ $strip->foto['focal']['x'] * 100 }}% {{ $strip->foto['focal']['y'] * 100 }}%"
            data-cms-field="foto"
        >
    @endif

    @if ($strip->knoppen !== [])
        <p data-cms-items="knoppen">
            @foreach ($strip->knoppen as $item)
                @if ($item['knop'])
                    <x-made-cms::link :link="$item['knop']['link']" field="knop">{{ $item['knop']['text'] }}</x-made-cms::link>
                @endif
            @endforeach
        </p>
    @endif
</section>
