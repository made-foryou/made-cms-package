{{-- The card "Links van en naar deze pagina" (design 15.2/16.2, issue #96): the links on the working copy to the site,
     elsewhere and broken, and under "Hier komen bezoekers vandaan" what points here. "Bekijk in Links" only for whoever
     opens Links. --}}
<section class="kaart" id="made-cms-links" aria-labelledby="made-cms-links-kop">
    <div class="sectiekop">
        <h2 id="made-cms-links-kop">{{ $t('pages.show.links.heading') }}</h2>
        @if ($links['url'] !== null)
            <a class="tekstlink klein" href="{{ $links['url'] }}">{{ $t('pages.show.links.open') }} <span aria-hidden="true">→</span></a>
        @endif
    </div>
    @if ($links['counts'] === [])
        <p class="kaart-tekst">{{ $t('pages.show.links.empty') }}</p>
    @else
        <ul class="linkcijfers">
            @foreach ($links['counts'] as $count)
                <li class="linkcijfer{{ $count['alarm'] ? ' alarm' : '' }}"><span class="linkcijfer-getal">{{ $count['number'] }}</span> <span class="linkcijfer-tekst">{{ $count['text'] }}</span></li>
            @endforeach
        </ul>
    @endif
    <div class="linkherkomst">
        <h3 class="veldlabel">{{ $t('pages.show.links.incoming') }}</h3>
        <p class="kaart-tekst">{{ $links['incoming'] }}</p>
    </div>
</section>
