{{-- The notice in "De basis" of a page or an article right after the basics moved a published one ($moved, AddressHint):
     where the address it left sends its visitors now, and the way to Redirects for an editor who opens it. --}}
@if ($moved !== null)
    <div class="melding" role="status">
        <span class="bol goed" aria-hidden="true"></span>
        <span class="melding-tekst"><strong>{{ $moved['saved'] }}</strong> {{ $moved['text'] }}@if ($moved['redirectsUrl'] !== null) <a class="tekstlink" href="{{ $moved['redirectsUrl'] }}">{{ $moved['redirects'] }}</a>@endif</span>
    </div>
@endif
