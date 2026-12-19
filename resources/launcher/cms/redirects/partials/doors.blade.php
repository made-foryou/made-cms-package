{{--
    The addresses where visitors found no page in the last 30 days (design 9.5), the urgent and the most visited first,
    each with the destination the CMS proposes; folded away below them the addresses only bots tried, which count
    nowhere, and then the addresses ignored before (17.9).
--}}
<section class="redirectsectie" aria-labelledby="made-cms-deuren">
    <div class="metalijst-kop">
        <h2 id="made-cms-deuren">{{ $t('redirects.screen.doors.heading') }}</h2>
        <span class="metalijst-kolommen">{{ $t('redirects.screen.doors.window') }}</span>
    </div>
    @if ($doors === [])
        <div class="redirectleeg">
            <span class="redirectleeg-kop"><span class="bol goed" aria-hidden="true"></span>{{ $t('redirects.screen.doors.empty_title') }}</span>
            <span>{{ $t('redirects.screen.doors.empty') }}</span>
        </div>
    @else
        <ul class="metarijen" role="list">
            @foreach ($doors as $door)
                @include('made-cms-package-launcher::cms.redirects.partials.door')
            @endforeach
        </ul>
    @endif

    @if ($botDoors !== null)
        <details class="deurenbots"{{ $botDoors['open'] ? ' open' : '' }}>
            <summary class="tekstlink klein">{{ $botDoors['label'] }}</summary>
            <p class="klein">{{ $t('redirects.screen.doors.bots_note') }}</p>
            <ul class="metarijen" role="list">
                @foreach ($botDoors['rows'] as $door)
                    @include('made-cms-package-launcher::cms.redirects.partials.door')
                @endforeach
            </ul>
        </details>
    @endif

    @if ($ignored !== [])
        <div class="redirectgenegeerd">
            <div class="metalijst-kop">
                <h3>{{ $t('redirects.screen.ignored.heading') }}</h3>
                <span class="klein">{{ $t('redirects.screen.ignored.note') }}</span>
            </div>
            <ul class="redirectgenegeerd-lijst" role="list">
                @foreach ($ignored as $door)
                    <li class="redirectgenegeerd-rij">
                        <span class="metarij-tekst">
                            <span class="deurrij-pad">{{ $door['path'] }}</span>
                            <span class="klein">{{ $door['meta'] }}</span>
                        </span>
                        <form method="post" action="{{ $door['restoreUrl'] }}">
                            @csrf
                            <button type="submit" class="actie" aria-label="{{ $door['restoreLabel'] }}">{{ $t('redirects.screen.ignored.restore') }}</button>
                        </form>
                    </li>
                @endforeach
            </ul>
            <p class="metalijst-uitleg">{{ $t('redirects.screen.ignored.footer') }}</p>
        </div>
    @endif
</section>
