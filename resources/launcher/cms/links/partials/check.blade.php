{{--
    When the addresses were checked (design 9.3), with the button that checks them all again. A round goes on after the
    answer, so while one runs the same place offers to load the screen again.
--}}
<form class="linkcontrole" method="post" action="{{ $check['url'] }}">
    @csrf
    @include('made-cms-package-launcher::cms.links.partials.address', ['fields' => $check['fields']])
    <span>{{ $check['text'] }} <span aria-hidden="true">·</span></span>
    @if ($check['running'])
        <a class="tekstlink klein" href="{{ $check['reloadUrl'] }}">{{ $t('links.screen.checked.reload') }}</a>
    @else
        <button type="submit" class="tekstlink klein">{{ $t('links.screen.checked.again') }}</button>
    @endif
</form>
