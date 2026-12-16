{{-- The address of the screen in a form, so its answer goes back to the list as it was (LinksAddress::query()). --}}
@foreach ($fields as $name => $value)
    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
@endforeach
