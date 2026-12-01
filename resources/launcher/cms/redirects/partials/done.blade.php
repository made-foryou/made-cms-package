{{-- What the last action did, said once where the editor goes on (RedirectsRedirect). --}}
@if ($done !== null)
    <div class="melding" role="status">
        <span class="bol goed" aria-hidden="true"></span>
        <span class="melding-tekst">{{ $done }}</span>
    </div>
@endif
