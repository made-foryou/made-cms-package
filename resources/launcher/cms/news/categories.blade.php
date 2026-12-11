@extends('made-cms-package-launcher::cms.layout', ['title' => $t('news.categories.title')])

{{--
    The screen Categorieën under Nieuws (design Nieuws 7.1–7.12). Every category is a card; Hernoemen and Weghalen are
    links that open a block on the card through the address, so the screen works without a script and a refusal comes
    back open. A name another category has comes back as the question whether the two go together. pages.js moves a
    category by its grip, dragged or with the arrows, with one PUT …/position, and then takes the list from the screen
    read again (data-swap).
--}}
@section('content')
    <section class="welkom">
        <div class="kop-tekst">
            @include('made-cms-package-launcher::cms.pages.partials.trail', ['here' => $t('news.categories.title'), 'current' => \Made\CmsPackage\Access\Enums\Screen::News])
            <h1 id="made-cms-titel">{{ $t('news.categories.title') }}</h1>
            <p class="intro">{{ $intro }}</p>
        </div>
    </section>

    <section class="blok ct-scherm" aria-label="{{ $t('news.categories.list_label') }}" data-pages data-config="{{ json_encode($config, JSON_THROW_ON_ERROR) }}">
        <div class="boom-meldplek" role="status" data-slot="tree-notice"></div>
        <template data-tree-notice>
            <div class="melding alarm">
                <span class="bol alarm" aria-hidden="true"></span>
                <span class="melding-tekst" data-slot="tree-notice-text"></span>
                <button type="button" class="mediabrowser-kruis" aria-label="{{ $t('news.categories.close_notice') }}" title="{{ $t('news.categories.close_notice') }}" data-slot="tree-notice-close">×</button>
            </div>
        </template>
        <p class="sr-only" aria-live="polite" data-slot="tree-announce"></p>

        <div class="ct-inhoud" data-swap="categories">
            @if ($listNotice !== null)
                <div class="melding" role="status">
                    <span class="bol goed" aria-hidden="true"></span>
                    <span class="melding-tekst">{{ $listNotice }}</span>
                </div>
            @endif

            @if ($categories === [])
                <p class="leeg ct-leeg"><strong>{{ $t('news.categories.empty_title') }}</strong> {{ $t('news.categories.empty_text') }}</p>
            @else
                <div class="sectiekop">
                    <h2>{{ $count }}</h2>
                    @if ($order !== null)
                        <span class="sectienoot">{{ $order }}</span>
                    @endif
                </div>
                <ol class="ct-lijst" data-categories data-moved="{{ $moved }}">
                    @foreach ($categories as $category)
                        @php($cardErrors = $errors->getBag($category['errors']))
                        <li @class(['ct-kaart', 'open' => $category['open'] !== null]) id="{{ $category['card'] }}" tabindex="-1" data-category="{{ $category['id'] }}" data-name="{{ $category['name'] }}" data-move="{{ $category['moveUrl'] }}">
                            <div class="ct-kop">
                                @if ($movable)
                                    <button type="button" class="ct-greep" aria-label="{{ $category['grip'] }}" title="{{ $t('news.categories.grip_title') }}" data-category-grip><svg width="14" height="20" viewBox="0 0 14 20" fill="currentColor" aria-hidden="true" focusable="false"><circle cx="4" cy="4" r="1.6"/><circle cx="10" cy="4" r="1.6"/><circle cx="4" cy="10" r="1.6"/><circle cx="10" cy="10" r="1.6"/><circle cx="4" cy="16" r="1.6"/><circle cx="10" cy="16" r="1.6"/></svg></button>
                                @endif
                                <span class="ct-naam"><span class="ct-titel">{{ $category['name'] }}</span><span class="ct-aantal">{{ $category['articles'] }}</span></span>
                                {{-- While a block is open on the card, its own Annuleren is the way back. --}}
                                @if ($category['open'] === null)
                                    <span class="ct-acties">
                                        <a class="actie klein" href="{{ $category['renameLink'] }}" aria-label="{{ $category['renameLabel'] }}">{{ $t('news.categories.rename') }}</a>
                                        <a class="actie klein" href="{{ $category['deleteLink'] }}" aria-label="{{ $category['deleteLabel'] }}">{{ $t('news.categories.delete') }}</a>
                                    </span>
                                @endif
                            </div>
                            @if ($movable)
                                <span class="ct-hint">{{ $t('news.categories.grip_hint') }}</span>
                            @endif

                            @if ($category['open'] === 'rename')
                                <form class="ct-blok" method="post" action="{{ $category['renameUrl'] }}">
                                    @csrf
                                    @method('PUT')
                                    <div class="ct-rij">
                                        <div @class(['veld', 'ct-veld', 'fout' => $cardErrors->has('name')])>
                                            <label for="{{ $category['renameField'] }}">{{ $t('news.categories.name') }}</label>
                                            <input id="{{ $category['renameField'] }}" type="text" name="name" value="{{ $cardErrors->any() ? old('name', $category['name']) : $category['name'] }}" maxlength="{{ $maxName }}" autocomplete="off" required @if ($cardErrors->has('name')) aria-invalid="true" aria-describedby="{{ $category['renameField'] }}-fout" @endif data-refocus>
                                        </div>
                                        <span class="ct-knoppen">
                                            <button type="submit" class="knop">{{ $t('news.categories.save') }}</button>
                                            <a class="tekstlink" href="{{ $category['cancelUrl'] }}">{{ $t('news.categories.cancel') }}</a>
                                        </span>
                                    </div>
                                    @if ($cardErrors->has('name'))
                                        <p class="veld-fout" id="{{ $category['renameField'] }}-fout">{{ $cardErrors->first('name') }}</p>
                                    @endif
                                    <p class="ct-zin">{{ $category['renameNote'] }}</p>
                                </form>
                            @endif

                            @if ($category['merge'] !== null)
                                <form class="ct-blok" method="post" action="{{ $category['renameUrl'] }}" role="group" aria-label="{{ $t('news.categories.merge_label') }}">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="name" value="{{ $category['merge']['name'] }}">
                                    <input type="hidden" name="merge" value="1">
                                    <p class="ct-vraag">{{ $category['merge']['question'] }}</p>
                                    <p class="ct-zin">{{ $category['merge']['note'] }}</p>
                                    @if ($cardErrors->has('name'))
                                        <p class="veld-fout">{{ $cardErrors->first('name') }}</p>
                                    @endif
                                    <div class="ct-rij ct-midden">
                                        <button type="submit" class="knop">{{ $t('news.categories.merge') }}</button>
                                        <a class="tekstlink" href="{{ $category['merge']['cancelUrl'] }}">{{ $t('news.categories.cancel') }}</a>
                                    </div>
                                </form>
                            @endif

                            @if ($category['delete'] !== null)
                                @php($delete = $category['delete'])
                                @php($chosen = $cardErrors->any() ? (string) old('to', '') : null)
                                <form class="ct-blok" method="post" action="{{ $delete['url'] }}" role="group" aria-label="{{ $t('news.categories.delete_group') }}">
                                    @csrf
                                    @method('DELETE')
                                    @if ($delete['empty'])
                                        <p class="ct-vraag">{{ $delete['question'] }}</p>
                                    @else
                                        <div @class(['veld', 'ct-veld', 'fout' => $cardErrors->has('to')])>
                                            <label class="ct-vraag" for="{{ $delete['field'] }}">{{ $delete['question'] }}</label>
                                            <select id="{{ $delete['field'] }}" name="to" @if ($cardErrors->has('to')) aria-invalid="true" aria-describedby="{{ $delete['field'] }}-fout" @endif data-refocus>
                                                @if ($delete['choose'])
                                                    <option value="">{{ $t('news.categories.choose') }}</option>
                                                @endif
                                                @foreach ($delete['options'] as $option)
                                                    <option value="{{ $option['value'] }}"{!! ($chosen === null ? $option['chosen'] : $chosen === $option['value']) ? ' selected' : '' !!}>{{ $option['label'] }}</option>
                                                @endforeach
                                            </select>
                                            @if ($cardErrors->has('to'))
                                                <p class="veld-fout" id="{{ $delete['field'] }}-fout">{{ $cardErrors->first('to') }}</p>
                                            @endif
                                        </div>
                                    @endif
                                    @foreach ($delete['notes'] as $note)
                                        <p class="ct-zin">{{ $note }}</p>
                                    @endforeach
                                    <div class="ct-rij ct-midden">
                                        <button type="submit" class="knop gevaar">{{ $t('news.categories.delete_yes') }}</button>
                                        <a class="tekstlink" href="{{ $category['cancelUrl'] }}">{{ $t('news.categories.cancel') }}</a>
                                    </div>
                                </form>
                            @endif

                            @if ($category['notice'] !== null)
                                <div class="ct-melding" role="status">
                                    <span class="bol goed" aria-hidden="true"></span>
                                    <span>{{ $category['notice'] }}</span>
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>

        {{-- What a move says on the card, filled in by pages.js from the list it reads again. --}}
        <template data-category-moved>
            <div class="ct-melding">
                <span class="bol goed" aria-hidden="true"></span>
                <span data-slot="category-moved-text"></span>
            </div>
        </template>
        <template data-tree-place>
            <li class="boom-plek ct-plek" aria-hidden="true"><span class="boom-plek-label" hidden></span></li>
        </template>

        @php($newErrors = $errors->getBag($newErrors))
        <form class="ct-nieuw" id="{{ $newField }}" tabindex="-1" method="post" action="{{ $storeUrl }}" aria-label="{{ $t('news.categories.new') }}">
            @csrf
            <div class="ct-rij">
                <div @class(['veld', 'ct-veld', 'fout' => $newErrors->has('name')])>
                    <label for="made-cms-nieuwe-categorie">{{ $t('news.categories.new') }}</label>
                    <input id="made-cms-nieuwe-categorie" type="text" name="name" value="{{ $newErrors->any() ? old('name', '') : '' }}" maxlength="{{ $maxName }}" placeholder="{{ $newPlaceholder }}" autocomplete="off" required aria-describedby="made-cms-nieuwe-categorie-{{ $newErrors->has('name') ? 'fout' : 'hint' }}" @if ($newErrors->has('name')) aria-invalid="true" @endif @if ($newErrors->any()) data-refocus @endif>
                </div>
                <span class="ct-knoppen"><button type="submit" class="knop">{{ $t('news.categories.add') }}</button></span>
            </div>
            @if ($newErrors->has('name'))
                <p class="veld-fout" id="made-cms-nieuwe-categorie-fout">{{ $newErrors->first('name') }}</p>
            @else
                <p class="veld-hint" id="made-cms-nieuwe-categorie-hint">{{ $newHint }}</p>
            @endif
        </form>
    </section>
@endsection

@push('scripts')
    <script type="module" src="{{ $treeScript }}"@if ($nonce) nonce="{{ $nonce }}"@endif></script>
@endpush
