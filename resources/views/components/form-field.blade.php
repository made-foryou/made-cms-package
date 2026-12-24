{{-- One field of a form on the site (components.form), with $field an Http\Site\VisitorField. --}}
@php
    // merge() escapes the values, such as the example an editor wrote; a bag made of them would not.
    $bag = static fn (array $attributes): \Illuminate\View\ComponentAttributeBag => (new \Illuminate\View\ComponentAttributeBag)->merge($attributes);
    $class = 'made-cms-form__field made-cms-form__field--'.str_replace('_', '-', $field->kind).($field->message === null && ($field->again['message'] ?? null) === null ? '' : ' made-cms-form__field--wrong');
@endphp
@if ($field->group !== null)
    <fieldset class="{{ $class }}" {{ $bag($field->group) }}>
        <legend class="made-cms-form__label">{{ $field->label }} @if ($field->optional !== null)<span class="made-cms-form__optional">{{ $field->optional }}</span>@endif</legend>
        @foreach ($field->options as $option)
            <label class="made-cms-form__option" for="{{ $option['id'] }}">
                <input id="{{ $option['id'] }}" name="{{ $field->name }}" value="{{ $option['value'] }}" {{ $bag($field->attributes) }} @checked($option['chosen'])>
                <span>{{ $option['label'] }}</span>
            </label>
        @endforeach
        @if ($field->other !== null)
            <input class="made-cms-form__other" id="{{ $field->other['id'] }}" name="{{ $field->other['name'] }}" value="{{ $field->other['value'] }}" aria-label="{{ $field->other['label'] }}" {{ $bag($field->other['attributes']) }}>
        @endif
        @include('made-cms-package::components.form-field-foot')
    </fieldset>
@elseif ($field->kind === 'checkbox')
    <div class="{{ $class }}">
        <label class="made-cms-form__option" for="{{ $field->id }}">
            <input id="{{ $field->id }}" name="{{ $field->name }}" value="1" {{ $bag($field->attributes) }} @checked($field->value)>
            <span>{{ $field->label }} @if ($field->optional !== null)<span class="made-cms-form__optional">{{ $field->optional }}</span>@endif</span>
        </label>
        @if ($field->link !== null)
            <a class="made-cms-form__link" href="{{ $field->link['href'] }}" target="{{ $field->link['target'] }}" rel="{{ $field->link['rel'] }}">{{ $field->link['text'] }}</a>
        @endif
        @include('made-cms-package::components.form-field-foot')
    </div>
@else
    <div class="{{ $class }}">
        <label class="made-cms-form__label" for="{{ $field->id }}">{{ $field->label }} @if ($field->optional !== null)<span class="made-cms-form__optional">{{ $field->optional }}</span>@endif</label>
        @if ($field->kind === 'long_text')
            {{-- A browser drops the first line break in a textarea, so one that belongs to the text needs one before it. --}}
            <textarea id="{{ $field->id }}" name="{{ $field->name }}" {{ $bag($field->attributes) }}>{{ "\n".$field->value }}</textarea>
        @elseif ($field->kind === 'select')
            <select id="{{ $field->id }}" name="{{ $field->name }}" {{ $bag($field->attributes) }}>
                <option value="">{{ $field->placeholder }}</option>
                @foreach ($field->options as $option)
                    <option value="{{ $option['value'] }}" @selected($option['chosen'])>{{ $option['label'] }}</option>
                @endforeach
            </select>
        @else
            <input id="{{ $field->id }}" name="{{ $field->name }}" value="{{ $field->value }}" {{ $bag($field->attributes) }}>
            @if ($field->unit !== null)
                <span class="made-cms-form__unit">{{ $field->unit }}</span>
            @endif
        @endif
        @include('made-cms-package::components.form-field-foot')
        @if ($field->again !== null)
            <label class="made-cms-form__label" for="{{ $field->again['id'] }}">{{ $field->again['label'] }}</label>
            <input id="{{ $field->again['id'] }}" name="{{ $field->again['name'] }}" value="{{ $field->again['value'] }}" {{ $bag($field->again['attributes']) }}>
            @if ($field->again['message'] !== null)
                <p class="made-cms-form__message" id="{{ $field->ids['message'] }}">{{ $field->again['message'] }}</p>
            @endif
        @endif
    </div>
@endif
