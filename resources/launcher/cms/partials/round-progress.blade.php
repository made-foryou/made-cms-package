{{--
    The progress of a round of work (Meta-overzicht, Alt-teksten): a mark per point put in order, the open one and those
    to come, or one bar for a long round, with the words beside it.
--}}
<div class="metavoortgang">
    @if ($place['segments'] !== null)
        <span class="stappen" aria-hidden="true">@foreach ($place['segments'] as $state)<span @class(['stap', $state => $state !== ''])></span>@endforeach</span>
    @else
        <svg class="metavoortgang-balk" viewBox="0 0 100 6" preserveAspectRatio="none" aria-hidden="true" focusable="false"><rect class="metabalk-spoor" width="100" height="6"/><rect class="metabalk-vulling" width="{{ $place['fill'] }}" height="6"/></svg>
    @endif
    <span class="metavoortgang-tekst">{{ $place['done'] }}</span>
</div>
