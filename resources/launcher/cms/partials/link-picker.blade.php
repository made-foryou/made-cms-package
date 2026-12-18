{{--
    The picker of a link (design 11.4, 11.5, 12.2): where a Link field or the link of a button goes, in a modal dialog
    above the edit shell. The side panel opens it with made-cms:choose-link on the dialog (link-picker.js). On the left
    the kinds of destination, on the right the part of the chosen kind, under a page or an article the place on it (its
    top or a strip) and the block "Voor deze plek", at the foot the choice. What a destination is (its title, its default, the check, the other places) comes from the server
    (urls.link_target); the articles too (urls.link_articles), only on a site with a collection, and the documents from
    the list of Media (urls.media_files). A document can be uploaded here too, with the one upload field, when the
    library takes documents. For an editor who opens Links a stored destination has its panel there, in a tab of its
    own so the edit goes on here (links_url). Its slots are named link-picker-*, so the side panel, which takes the first slot of a name
    in the shell, never finds them.
--}}
@php($p = fn (string $key, array $replace = []): string => $t('cms.edit.link_picker.'.$key, $replace))
<dialog class="kiezer linkkiezer" data-link-picker aria-modal="true" aria-labelledby="made-cms-linkkiezer-kop" aria-describedby="made-cms-linkkiezer-voor">
    <div class="kiezer-kop">
        <div class="kiezer-titel">
            <span class="eyebrow">{{ $p('eyebrow') }}</span>
            <h2 id="made-cms-linkkiezer-kop">{{ $p('title') }}</h2>
            <span class="kiezer-voor" id="made-cms-linkkiezer-voor" data-slot="link-picker-for"></span>
        </div>
        <button type="button" class="kiezer-sluit" aria-label="{{ $p('close') }}" data-slot="link-picker-close"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
    </div>

    <div class="linkkiezer-lijf">
        <div class="linkkiezer-soorten">
            <div class="linkkiezer-soortlijst" role="group" aria-label="{{ $p('kinds') }}">
                @foreach (['page', 'article', 'address', 'email', 'phone', 'file'] as $kind)
                    @continue($kind === 'article' && ! $linkPicker['articles'])
                    <button type="button" class="kmap" aria-pressed="false" data-kind="{{ $kind }}"><span class="kicoon">@include('made-cms-package-launcher::cms.partials.link-icons', ['linkIcon' => $kind])</span><span class="kmap-naam">{{ $p('kind.'.$kind) }}</span></button>
                @endforeach
            </div>
            <p class="veld-hint">{{ $p('place_hint') }}</p>
        </div>

        <div class="linkkiezer-deel">
            <section class="linkkiezer-soort" data-part-of="page" aria-label="{{ $p('kind.page') }}" hidden>
                <div class="veld linkkiezer-zoek">
                    <label for="made-cms-linkkiezer-pagina">{{ $p('page_search') }}</label>
                    <input type="search" id="made-cms-linkkiezer-pagina" autocomplete="off" spellcheck="false" aria-describedby="made-cms-linkkiezer-pagina-hint" data-slot="link-picker-page-search">
                    <p class="veld-hint" id="made-cms-linkkiezer-pagina-hint">{{ $p('page_search_hint') }}</p>
                </div>
                <div class="linkkiezer-rijen" role="group" aria-label="{{ $p('kind.page') }}" data-slot="link-picker-pages"></div>
                <p class="veld-hint" data-slot="link-picker-no-pages" hidden></p>
            </section>

            @if ($linkPicker['articles'])
                <section class="linkkiezer-soort" data-part-of="article" aria-label="{{ $p('kind.article') }}" hidden>
                    <div class="veld linkkiezer-zoek">
                        <label for="made-cms-linkkiezer-bericht">{{ $p('article_search') }}</label>
                        <input type="search" id="made-cms-linkkiezer-bericht" autocomplete="off" spellcheck="false" aria-describedby="made-cms-linkkiezer-bericht-hint" data-slot="link-picker-article-search">
                        <p class="veld-hint" id="made-cms-linkkiezer-bericht-hint">{{ $p('article_search_hint') }}</p>
                    </div>
                    <div class="linkkiezer-rijen" role="group" aria-label="{{ $p('kind.article') }}" aria-busy="false" data-slot="link-picker-articles"></div>
                    <p class="veld-hint" role="status" data-slot="link-picker-articles-status"></p>
                </section>
            @endif

            {{-- A place on the chosen page or article: its top or one of its strips, which the server names. --}}
            <div class="linkkiezer-plek" data-slot="link-picker-strips" hidden>
                <div class="linkkiezer-bestanden-kop">
                    <span class="veld-label" id="made-cms-linkkiezer-plek" data-slot="link-picker-strips-title"></span>
                    <span class="veld-hint">{{ $p('strips_optional') }}</span>
                </div>
                <div class="linkkiezer-ankers" role="group" aria-labelledby="made-cms-linkkiezer-plek" data-slot="link-picker-strip-list">
                    <button type="button" class="linkkiezer-anker" aria-pressed="true" data-strip="">{{ $p('strips_top') }}</button>
                </div>
                <p class="veld-hint">{{ $p('strips_hint') }}</p>
            </div>

            <section class="linkkiezer-soort" data-part-of="address" aria-label="{{ $p('kind.address') }}" hidden>
                <div class="veld">
                    <label for="made-cms-linkkiezer-adres">{{ $p('address') }}</label>
                    <input type="url" id="made-cms-linkkiezer-adres" inputmode="url" autocomplete="off" spellcheck="false" placeholder="{{ $p('address_placeholder') }}" aria-describedby="made-cms-linkkiezer-adres-hint made-cms-linkkiezer-adres-fout" data-slot="link-picker-url">
                    <p class="veld-hint" id="made-cms-linkkiezer-adres-hint">{{ $p('address_hint') }}</p>
                    <p class="veld-fout" id="made-cms-linkkiezer-adres-fout" data-slot="link-picker-url-error" hidden></p>
                </div>
                <p class="linkkiezer-controle" data-slot="link-picker-check" hidden><span class="linkkiezer-stip" aria-hidden="true"></span><span data-slot="link-picker-check-text"></span></p>
            </section>

            <section class="linkkiezer-soort" data-part-of="email" aria-label="{{ $p('kind.email') }}" hidden>
                <div class="veld">
                    <label for="made-cms-linkkiezer-email">{{ $p('email') }}</label>
                    <input type="email" id="made-cms-linkkiezer-email" autocomplete="off" spellcheck="false" aria-describedby="made-cms-linkkiezer-email-fout" data-slot="link-picker-email">
                    <p class="veld-fout" id="made-cms-linkkiezer-email-fout" data-slot="link-picker-email-error" hidden></p>
                </div>
                <div class="veld">
                    <label for="made-cms-linkkiezer-onderwerp">{{ $p('subject') }}</label>
                    <input type="text" id="made-cms-linkkiezer-onderwerp" autocomplete="off" placeholder="{{ $p('subject_placeholder') }}" aria-describedby="made-cms-linkkiezer-onderwerp-hint" data-slot="link-picker-subject">
                    <p class="veld-hint" id="made-cms-linkkiezer-onderwerp-hint">{{ $p('subject_hint') }}</p>
                </div>
            </section>

            <section class="linkkiezer-soort" data-part-of="phone" aria-label="{{ $p('kind.phone') }}" hidden>
                <div class="veld">
                    <label for="made-cms-linkkiezer-telefoon">{{ $p('phone') }}</label>
                    <input type="tel" id="made-cms-linkkiezer-telefoon" autocomplete="off" placeholder="{{ $p('phone_placeholder') }}" aria-describedby="made-cms-linkkiezer-telefoon-hint made-cms-linkkiezer-telefoon-fout" data-slot="link-picker-tel">
                    <p class="veld-hint" id="made-cms-linkkiezer-telefoon-hint">{{ $p('phone_hint') }}</p>
                    <p class="veld-fout" id="made-cms-linkkiezer-telefoon-fout" data-slot="link-picker-tel-error" hidden></p>
                </div>
            </section>

            <section class="linkkiezer-soort" data-part-of="file" aria-label="{{ $p('kind.file') }}" hidden>
                <div class="veld linkkiezer-zoek">
                    <label for="made-cms-linkkiezer-bestand">{{ $p('file_search') }}</label>
                    <input type="search" id="made-cms-linkkiezer-bestand" autocomplete="off" spellcheck="false" aria-describedby="made-cms-linkkiezer-bestand-hint" data-slot="link-picker-file-search">
                    <p class="veld-hint" id="made-cms-linkkiezer-bestand-hint">{{ $p('file_search_hint') }}</p>
                </div>
                <div class="linkkiezer-bestanden-kop">
                    <span class="veld-label" id="made-cms-linkkiezer-bestanden">{{ $p('files') }}</span>
                    @if ($linkPicker['upload'] !== null)
                        <button type="button" class="actie klein" aria-expanded="false" aria-controls="made-cms-linkkiezer-upload" data-slot="link-picker-file-upload">{{ $p('file_upload') }}</button>
                    @endif
                </div>
                @if ($linkPicker['upload'] !== null)
                    <div class="linkkiezer-upload" id="made-cms-linkkiezer-upload" data-slot="link-picker-upload" hidden>
                        @include('made-cms-package-launcher::cms.partials.upload', ['upload' => $linkPicker['upload']])
                    </div>
                @endif
                <div class="linkkiezer-rijen" role="group" aria-labelledby="made-cms-linkkiezer-bestanden" aria-busy="false" data-slot="link-picker-files"></div>
                <p class="veld-hint" role="status" data-slot="link-picker-files-status"></p>
                <p class="veld-hint">{{ $p('file_hint') }}</p>
            </section>

            {{-- Where the destination stands elsewhere on the site, with the text of each link there. --}}
            <div class="linkkiezer-elders" data-slot="link-picker-elsewhere" hidden>
                <span class="veld-label" data-slot="link-picker-elsewhere-title"></span>
                <ul class="linkkiezer-plekken" data-slot="link-picker-places"></ul>
                <span class="veld-hint" data-slot="link-picker-more"></span>
                <span class="veld-hint" data-slot="link-picker-links-once" hidden>{{ $p('links_once') }}</span>
                <a class="tekstlink klein" target="_blank" rel="noopener" data-slot="link-picker-links" hidden>{{ $p('links') }} <span aria-hidden="true">→</span><span class="sr-only"> {{ $p('links_new_tab') }}</span></a>
            </div>

            <div class="plekblok" data-slot="link-picker-place" hidden>
                <div class="plekblok-rij">
                    <span class="veld-label">{{ $p('place') }}</span>
                    <span class="plekchip" data-slot="link-picker-chip" data-follows="{{ $p('follows') }}" data-differs="{{ $p('differs') }}"></span>
                </div>
                @foreach (['new_tab', 'nofollow', 'sponsored', 'ugc'] as $option)
                    <div class="plekblok-rij" data-option="{{ $option }}" hidden>
                        <span class="schakel-tekst">
                            <span class="plekblok-naam" id="made-cms-linkkiezer-{{ $option }}">{{ $p('option.'.$option) }}</span>
                            <span class="veld-hint" id="made-cms-linkkiezer-{{ $option }}-uitleg">{{ $p('option_hint.'.$option) }} <span data-slot="link-picker-default" data-on="{{ $p('default_on') }}" data-off="{{ $p('default_off') }}"></span></span>
                        </span>
                        <button type="button" class="schakel" role="switch" aria-checked="false" aria-labelledby="made-cms-linkkiezer-{{ $option }}" aria-describedby="made-cms-linkkiezer-{{ $option }}-uitleg" data-switch="{{ $option }}"></button>
                    </div>
                @endforeach
                <div class="plekblok-voet">
                    <span class="veld-hint" data-slot="link-picker-default-text"></span>
                    <button type="button" class="actie klein" data-slot="link-picker-back" hidden>{{ $p('back') }}</button>
                    <a class="tekstlink klein" target="_blank" rel="noopener" data-slot="link-picker-links-default" hidden>{{ $p('links_default') }} <span aria-hidden="true">→</span><span class="sr-only"> {{ $p('links_new_tab') }}</span></a>
                </div>
            </div>
        </div>
    </div>

    <div class="kiezer-voet">
        <div class="kiezer-keuze">
            <span class="linkicoon" aria-hidden="true" data-slot="link-picker-icon">@include('made-cms-package-launcher::cms.partials.link-icons')</span>
            <span class="kiezer-keuze-tekst" role="status">
                <span class="kiezer-naam" data-slot="link-picker-name" data-nothing="{{ $p('nothing') }}">{{ $p('nothing') }}</span>
                <span class="veld-hint" data-slot="link-picker-sub" data-nothing="{{ $p('nothing_hint') }}">{{ $p('nothing_hint') }}</span>
            </span>
        </div>
        <div class="kiezer-knoppen">
            <button type="button" class="tekstlink" data-slot="link-picker-cancel">{{ $p('cancel') }}</button>
            <button type="button" class="knop" aria-disabled="true" data-slot="link-picker-use">{{ $p('use') }}</button>
        </div>
    </div>

    {{-- A page or an article to choose; a page is indented by its depth in the tree. --}}
    <template data-link-picker-row>
        <button type="button" class="linkrij" aria-pressed="false">
            <span class="linkrij-slash" aria-hidden="true">/</span>
            <span class="linkrij-naam" data-slot="link-picker-row-title"></span>
            <span class="linkrij-pad" data-slot="link-picker-row-path"></span>
            <span class="pil" data-slot="link-picker-row-pill" hidden></span>
            <span class="linkrij-datum" data-slot="link-picker-row-date"></span>
            <span class="linkrij-vink" aria-hidden="true"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M5 12l5 5L20 7"/></svg></span>
        </button>
    </template>
    {{-- A document of Media to choose: its name with its extension, and its kind, size and folder. --}}
    <template data-link-picker-file>
        <button type="button" class="linkrij linkrij-bestand" aria-pressed="false">
            <span class="linkrij-icoon" aria-hidden="true">@include('made-cms-package-launcher::cms.partials.link-icons', ['linkIcon' => 'file'])</span>
            <span class="linkrij-tekst">
                <span class="linkrij-naam" data-slot="link-picker-file-name"></span>
                <span class="linkrij-pad" data-slot="link-picker-file-meta"></span>
            </span>
            <span class="linkrij-vink" aria-hidden="true"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M5 12l5 5L20 7"/></svg></span>
        </button>
    </template>
    <template data-link-picker-strip>
        <button type="button" class="linkkiezer-anker" aria-pressed="false"></button>
    </template>
    <template data-link-picker-place>
        <li><span class="linkkiezer-plek-titel" data-slot="link-picker-place-title"></span> <span class="veld-hint" data-slot="link-picker-place-text"></span></li>
    </template>
</dialog>
