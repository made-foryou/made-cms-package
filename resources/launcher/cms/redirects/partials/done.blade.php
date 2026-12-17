{{-- What the last action did, said once where the editor goes on (RedirectsRedirect, LinksRedirect), with a dot that says how it went ($doneTone, else goed). --}}
@if ($done !== null)
    <div class="melding" role="status">
        <span class="bol {{ $doneTone ?? 'goed' }}" aria-hidden="true"></span>
        <span class="melding-tekst">{{ $done }}</span>
    </div>
@endif
