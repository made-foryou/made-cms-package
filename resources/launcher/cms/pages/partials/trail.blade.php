{{-- Where the editor is: "<the screen> / <here>", the screen of the shell ($current) linking to $indexUrl. --}}
<nav class="kruimel" aria-label="{{ $t('pages.show.trail') }}">
    <a href="{{ $indexUrl }}">{{ ($current ?? \Made\CmsPackage\Access\Enums\Screen::Pages)->label() }}</a>
    <span class="kruimel-slash" aria-hidden="true">/</span>
    <span class="kruimel-hier">{{ $here }}</span>
    {{ $slot ?? '' }}
</nav>
