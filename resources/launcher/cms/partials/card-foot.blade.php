{{--
    The foot of a card that saves on its own with a plain form (form[data-unsaved]: Delen of a page or an article, De
    basis and In de lijst of an article): Opslaan, "Niet opgeslagen" while what the form sends differs from what it
    held when the screen came (cms.js), and right after saving "Opgeslagen" with what that did, until the first change.
    A card with a photo field also says it waits for an upload; share.js decides when its Opslaan can be pressed.

    $foot: save, unsaved (texts); refused (bool: the server refused what the form holds, so it is not saved);
    saved, savedText (texts right after saving, else null); waiting (text of a card with a photo field, else null);
    disabled (bool: Opslaan starts disabled).
--}}
<div class="deelvoet">
    <button type="submit" class="knop"@if ($foot['waiting'] !== null) data-slot="share-save"@endif @disabled($foot['disabled'])>{{ $foot['save'] }}</button>
    <span class="deelvoet-stand" data-unsaved-stand @if (! $foot['refused']) hidden @endif><span class="bol let" aria-hidden="true"></span>{{ $foot['unsaved'] }}</span>
    @if ($foot['waiting'] !== null)
        <span class="sectienoot" data-slot="share-waiting" hidden>{{ $foot['waiting'] }}</span>
    @endif
    @if ($foot['saved'] !== null)
        <span class="deelvoet-stand" role="status" data-saved-stand><span class="bol goed" aria-hidden="true"></span>{{ $foot['saved'] }}</span>
        @if ($foot['savedText'] !== null)
            <span class="sectienoot" data-saved-stand>{{ $foot['savedText'] }}</span>
        @endif
    @endif
</div>
