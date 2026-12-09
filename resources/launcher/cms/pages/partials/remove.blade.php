{{--
    The card that removes a page or an article (RemovalCard), the last card of its screen, with the dialog of the step
    that is open. A page of the tree can be hidden instead ($hideable), an article cannot.
--}}
<section class="kaart" aria-labelledby="made-cms-weghalen">
    <div class="sectiekop">
        <h2 id="made-cms-weghalen">{{ $removal['heading'] }}</h2>
    </div>
    @error('delete')
        <p class="veld-fout" role="alert">{{ $message }}</p>
    @enderror
    @if ($hideable)
        @error('visible')
            <p class="veld-fout" role="alert">{{ $message }}</p>
        @enderror
        @if ($page['hidden'])
            <p class="kaart-tekst">{{ $t('pages.show.delete.hidden_text', ['title' => $page['title']]) }}</p>
        @endif
    @endif
    <p class="kaart-tekst">{{ $removal['text'] }}</p>
    @if ($hideable && ! $page['hidden'])
        <p class="kaart-tekst">{{ $t('pages.show.delete.hide_text', ['title' => $page['title']]) }}</p>
    @endif
    <div class="knoppen weghalen">
        @if ($hideable)
            <form method="post" action="{{ $visibilityUrl }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="visible" value="{{ $page['hidden'] ? 1 : 0 }}">
                <button type="submit" class="knop stil">{{ $t($page['hidden'] ? 'pages.show.delete.show' : 'pages.show.delete.hide') }}</button>
            </form>
        @endif
        @if ($removal['blocked'])
            <button type="button" class="knop stil" disabled>{{ $removal['button'] }}</button>
        @else
            <a class="knop stil" href="{{ $removal['openUrl'] }}">{{ $removal['button'] }}</a>
        @endif
    </div>
    @if ($removal['dialog'] !== null)
        @include('made-cms-package-launcher::cms.pages.partials.delete', ['dialog' => $removal['dialog']])
    @endif
</section>
