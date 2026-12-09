{{--
    The card "Wat erop staat" (design 15.2) on the screen of a page or an article, in the words of its screen ($words,
    CardWords): the strips of the working copy, each with the way into the edit shell. An article says first what is
    changed on its screen and not on the site ($stripsIntro).
--}}
<section class="kaart" aria-labelledby="made-cms-inhoud">
    <div class="sectiekop">
        <h2 id="made-cms-inhoud">{{ $words->text('strips.heading') }}</h2>
        <a class="tekstlink klein" href="{{ $editUrl }}">{{ $words->text('strips.edit_all') }} <span aria-hidden="true">→</span></a>
    </div>
    @isset($stripsIntro)
        <p class="kaart-tekst">{{ $stripsIntro }}</p>
    @endisset
    @if ($strips === [])
        <p class="kaart-tekst">{{ $words->text('strips.empty') }}</p>
    @else
        <ul class="stroken">
            @foreach ($strips as $strip)
                <li class="strook inhoudrij">
                    <span class="strook-tekst">
                        <span class="strook-naam">{{ $strip['label'] }}</span>
                        <span class="strook-samenvatting">{{ $strip['summary'] }}</span>
                    </span>
                    @if ($strip['hidden'])
                        <span class="status">{{ $t('cms.edit.hidden') }}</span>
                    @endif
                    @if ($strip['fields'] !== null)
                        <span class="strook-velden">{{ $strip['fields'] }}</span>
                    @endif
                    @if ($strip['editUrl'] !== null)
                        <a class="actie klein" href="{{ $strip['editUrl'] }}" aria-label="{{ $words->text('strips.edit_label', ['strip' => $strip['label']]) }}">{{ $words->text('strips.edit') }}</a>
                    @endif
                </li>
            @endforeach
        </ul>
        <p class="strook-uitleg">{{ $words->text('strips.hint') }}</p>
    @endif
</section>
