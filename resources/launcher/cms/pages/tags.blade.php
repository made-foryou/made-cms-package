@extends('made-cms-package-launcher::cms.layout', ['title' => $t('pages.tags_screen.title')])

{{--
    The screen Tags under the pages (no design): every tag with its number of pages. Hernoemen opens a plain form on the
    card; a name another tag has comes back as a question on the card, which sends the name again with merge=1.
    Weghalen asks first. A change goes back to the card of the tag, which says once what happened.
--}}
@section('content')
    <section class="welkom">
        <div class="kop-tekst">
            @include('made-cms-package-launcher::cms.pages.partials.trail', ['here' => $t('pages.tags_screen.title')])
            <h1 id="made-cms-titel">{{ $t('pages.tags_screen.title') }}</h1>
            <p class="intro">{{ $t('pages.tags_screen.intro') }}</p>
        </div>
    </section>

    <section class="blok" aria-labelledby="made-cms-alle-tags">
        <div class="sectiekop">
            <h2 id="made-cms-alle-tags">{{ $t('pages.tags_screen.heading') }}</h2>
            <span class="sectienoot">{{ $t('pages.tags_screen.order') }}</span>
        </div>
        @if ($listNotice !== null)
            <div class="melding" role="status">
                <span class="bol goed" aria-hidden="true"></span>
                <span class="melding-tekst">{{ $listNotice }}</span>
            </div>
        @endif
        @if ($tags === [])
            <p class="leeg">{{ $t('pages.tags_screen.empty') }}</p>
        @else
            <ul class="taglijst">
                @foreach ($tags as $tag)
                    @php($tagErrors = $errors->getBag($tag['errors']))
                    <li class="tagkaart" id="{{ $tag['card'] }}" tabindex="-1">
                        <div class="tagkaart-kop"><span class="tagkaart-naam">{{ $tag['name'] }}</span><span class="tagkaart-aantal">{{ $tag['pages'] }}</span></div>
                        @if ($tag['notice'] !== null)
                            <div class="melding" role="status">
                                <span class="bol goed" aria-hidden="true"></span>
                                <span class="melding-tekst">{{ $tag['notice'] }}</span>
                            </div>
                        @endif
                        @if ($tag['merge'] !== null)
                            <div class="tagkaart-samenvoegen">
                                <div class="melding let" role="status">
                                    <span class="bol let" aria-hidden="true"></span>
                                    <span class="melding-tekst">{{ $tag['merge']['question'] }}</span>
                                </div>
                                <form method="post" action="{{ $tag['renameUrl'] }}">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="name" value="{{ $tag['merge']['name'] }}">
                                    <input type="hidden" name="merge" value="1">
                                    <div class="knoppen">
                                        <button type="submit" class="knop">{{ $t('pages.tags_screen.merge') }}</button>
                                        <a class="knop stil" href="{{ $tag['cancelUrl'] }}">{{ $t('pages.tags_screen.cancel') }}</a>
                                    </div>
                                </form>
                            </div>
                        @endif
                        {{-- While the card asks whether to put the tag together with another, Annuleren is the way back. --}}
                        @if ($tag['merge'] === null)
                            <div class="tagkaart-acties">
                                <details class="tagkaart-hernoem"{!! $tagErrors->any() ? ' open' : '' !!}>
                                    <summary class="actie">{{ $t('pages.tags_screen.rename') }}</summary>
                                    <form class="formulier" method="post" action="{{ $tag['renameUrl'] }}">
                                        @csrf
                                        @method('PUT')
                                        <div @class(['veld', 'fout' => $tagErrors->has('name')])>
                                            <label for="{{ $tag['field'] }}">{{ $tag['renameLabel'] }}</label>
                                            <input id="{{ $tag['field'] }}" type="text" name="name" value="{{ $tagErrors->any() ? old('name', $tag['name']) : $tag['name'] }}" autocomplete="off" required @if ($tagErrors->has('name')) aria-invalid="true" aria-describedby="{{ $tag['field'] }}-fout" @endif>
                                            @if ($tagErrors->has('name'))
                                                <p class="veld-fout" id="{{ $tag['field'] }}-fout">{{ $tagErrors->first('name') }}</p>
                                            @endif
                                        </div>
                                        <div class="knoppen">
                                            <button type="submit" class="knop klein">{{ $t('pages.tags_screen.save') }}</button>
                                        </div>
                                    </form>
                                </details>
                                <details class="bevestig tagkaart-weg">
                                    <summary class="actie">{{ $t('pages.tags_screen.delete') }}</summary>
                                    <div class="melding let">
                                        <span class="bol let" aria-hidden="true"></span>
                                        <span class="melding-tekst">{{ $tag['deleteQuestion'] }}</span>
                                    </div>
                                    <form method="post" action="{{ $tag['deleteUrl'] }}">
                                        @csrf
                                        @method('DELETE')
                                        <div class="knoppen">
                                            <button type="submit" class="knop gevaar">{{ $t('pages.tags_screen.delete_yes') }}</button>
                                        </div>
                                    </form>
                                </details>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endsection
