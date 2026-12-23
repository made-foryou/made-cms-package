{{-- What stands under the input of a field on the site: how far a long text is, what is wrong and the explanation. --}}
@if ($field->counter !== null)
    <p class="made-cms-form__counter" id="{{ $field->ids['counter'] }}" data-made-cms-counter data-for="{{ $field->id }}" data-text="{{ $field->counter['text'] }}">{{ $field->counter['limit'] }}</p>
@endif
@if ($field->message !== null)
    <p class="made-cms-form__message" id="{{ $field->ids['message'] }}">{{ $field->message }}</p>
@endif
@if ($field->help !== null)
    <p class="made-cms-form__help" id="{{ $field->ids['help'] }}">{{ $field->help }}</p>
@endif
