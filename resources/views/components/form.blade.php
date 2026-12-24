{{--
    A form of the CMS as a visitor fills it in (<x-made-cms::form>, Http\Site\VisitorForm): plain HTML without a
    stylesheet, for the site to style by its classes or to publish and change (made-cms-package-views). Keep the names,
    the ids and the hidden fields: the CMS reads the names, and an answer goes back to the ids. So an id the page gives the
    component is left out.
--}}
@if ($form->thanks !== null)
    <div {{ $attributes->except('id')->merge(['id' => $form->id, 'class' => 'made-cms-form made-cms-form--sent']) }} role="status" tabindex="-1">
        <p class="made-cms-form__thanks">{!! nl2br(e($form->thanks)) !!}</p>
    </div>
@elseif ($form->closed !== null)
    <div {{ $attributes->except('id')->merge(['id' => $form->id, 'class' => 'made-cms-form made-cms-form--closed']) }} @if ($form->closed['answers'] !== []) role="alert" tabindex="-1" @endif>
        <p class="made-cms-form__closed">{{ $form->closed['text'] }}</p>
        @if ($form->closed['answers'] !== [])
            <dl class="made-cms-form__answers">
                @foreach ($form->closed['answers'] as $line)
                    <dt>{{ $line['label'] }}</dt>
                    <dd>{!! nl2br(e($line['answer'])) !!}</dd>
                @endforeach
            </dl>
        @endif
    </div>
@else
    <form {{ $attributes->except('id')->merge(['id' => $form->id, 'class' => 'made-cms-form']) }} @if ($form->action !== null) method="post" action="{{ $form->action }}" @endif novalidate>
        @foreach ($form->hidden as $name => $value)
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endforeach
        @if ($form->notice !== null)
            <p class="made-cms-form__notice" role="alert">{{ $form->notice }}</p>
        @endif
        @foreach ($form->fields as $field)
            @include('made-cms-package::components.form-field', ['field' => $field])
        @endforeach
        <button type="submit" class="made-cms-form__submit" @disabled($form->action === null)>{{ $form->submit() }}</button>
    </form>
    @if ($form->counts())
        @once
            <script src="{{ \Made\CmsPackage\Http\Controllers\Access\LauncherAssetController::url('form.js') }}" defer></script>
        @endonce
    @endif
@endif
