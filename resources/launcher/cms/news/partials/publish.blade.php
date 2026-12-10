{{--
    The card "Publiceren" of an article (Nieuws 3.1–3.3, PublishCard): when visitors see it with what can be done now,
    then its date and whether it is featured. Every action is a plain form that works at once; the switch Uitgelicht
    is a button that sends the other value. Planning, changing the date and taking it off the
    site open in the card first (a details element, also without a script) and stand open again after a refusal, with
    what was typed.
--}}
@php
    $schedule = $publish['schedule'];
    $date = $publish['date'];
    $featured = $publish['featured'];
    $scheduleOpen = $errors->has('publish_at');
    $dateOpen = $errors->has('dated_on');
@endphp
<section class="kaart publiceren" aria-labelledby="made-cms-publiceren" data-stand="{{ $publish['state'] }}">
    <div class="sectiekop">
        <h2 id="made-cms-publiceren">{{ $words->text('publish.heading') }}</h2>
        <span class="sectienoot">{{ $words->text('publish.caption') }}</span>
    </div>
    @if ($publish['notice'] !== null)
        <div class="melding" role="status">
            <span class="bol goed" aria-hidden="true"></span>
            <span class="melding-tekst">{{ $publish['notice'] }}</span>
        </div>
    @endif
    <div class="publiceerrij">
        <span class="schakel-tekst">
            <span class="publiceer-kop">{{ $publish['title'] }}</span>
            <span class="veld-hint">{{ $publish['text'] }}</span>
        </span>
        @if ($publish['publish'] !== null)
            <form class="publiceer-actie" method="post" action="{{ $publish['publish']['url'] }}">
                @csrf
                <button type="submit" @class(['knop', 'stil' => ! $publish['publish']['primary']])>{{ $publish['publish']['label'] }}</button>
            </form>
        @endif
        @if ($schedule !== null)
            <details class="openklap"{{ $scheduleOpen ? ' open' : '' }}>
                <summary class="knop stil">{{ $schedule['label'] }}</summary>
                <form class="openklap-formulier" method="post" action="{{ $schedule['url'] }}">
                    @csrf
                    @method('PUT')
                    <div @class(['veld', 'fout' => $scheduleOpen])>
                        <label for="made-cms-publish_at">{{ $schedule['moment'] }}</label>
                        <input id="made-cms-publish_at" type="datetime-local" name="publish_at" value="{{ old('publish_at', $schedule['value']) }}" step="60" required @if ($schedule['zone'] !== null) aria-describedby="made-cms-publish_at-hint" @endif @if ($scheduleOpen) aria-invalid="true" aria-errormessage="made-cms-publish_at-fout" @endif>
                        @error('publish_at')
                            <p class="veld-fout" id="made-cms-publish_at-fout">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit" class="knop">{{ $schedule['save'] }}</button>
                    @if ($schedule['zone'] !== null)
                        <p class="veld-hint" id="made-cms-publish_at-hint">{{ $schedule['zone'] }}</p>
                    @endif
                </form>
                @if ($schedule['cancel'])
                    <form class="openklap-formulier" method="post" action="{{ $schedule['url'] }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="knop stil">{{ $words->text('publish.unschedule') }}</button>
                    </form>
                @endif
            </details>
        @endif
        @if ($publish['offline'] !== null)
            <details class="openklap">
                <summary class="knop stil">{{ $words->text('publish.offline_action') }}</summary>
                <p class="kaart-tekst">{{ $publish['offline']['confirm'] }}</p>
                <form class="openklap-formulier" method="post" action="{{ $publish['offline']['url'] }}">
                    @csrf
                    <button type="submit" class="knop">{{ $publish['offline']['button'] }}</button>
                </form>
            </details>
        @endif
    </div>
    @error('publish')
        <p class="veld-fout" role="alert">{{ $message }} <a class="tekstlink klein" href="{{ $editUrl }}">{{ $words->text('publish.open_site') }}</a></p>
    @enderror
    <div class="publiceerrij">
        <span class="schakel-tekst">
            <span class="publiceer-kop">{{ $date['text'] }}</span>
            <span class="veld-hint">{{ $date['hint'] }}</span>
        </span>
        @if ($date['change'] !== null)
            <details class="openklap"{{ $dateOpen ? ' open' : '' }}>
                <summary class="knop stil">{{ $words->text('publish.date.change') }}</summary>
                <form class="openklap-formulier" method="post" action="{{ $date['change']['url'] }}">
                    @csrf
                    @method('PUT')
                    <div @class(['veld', 'fout' => $dateOpen])>
                        <label for="made-cms-dated_on">{{ $words->text('publish.date.field') }}</label>
                        <input id="made-cms-dated_on" type="date" name="dated_on" value="{{ old('dated_on', $date['change']['value']) }}" max="{{ $date['change']['max'] }}" required aria-describedby="made-cms-dated_on-hint" @if ($dateOpen) aria-invalid="true" aria-errormessage="made-cms-dated_on-fout" @endif>
                        @error('dated_on')
                            <p class="veld-fout" id="made-cms-dated_on-fout">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit" class="knop">{{ $words->text('publish.date.save') }}</button>
                    <p class="veld-hint" id="made-cms-dated_on-hint">{{ $words->text('publish.date.field_hint') }}</p>
                </form>
            </details>
        @endif
    </div>
    <div class="publiceerrij">
        <span class="schakel-tekst">
            <span class="publiceer-kop" id="made-cms-uitgelicht">{{ $featured['label'] }}</span>
            <span class="veld-hint" id="made-cms-uitgelicht-hint">{{ $featured['hint'] }}</span>
        </span>
        <form class="publiceer-uitgelicht" method="post" action="{{ $featured['url'] }}">
            @csrf
            <input type="hidden" name="featured" value="{{ $featured['value'] }}">
            <input type="hidden" name="back" value="article">
            <button type="submit" class="schakel" role="switch" aria-checked="{{ $featured['on'] ? 'true' : 'false' }}" aria-labelledby="made-cms-uitgelicht" aria-describedby="made-cms-uitgelicht-hint"></button>
        </form>
    </div>
    @error('featured')
        <p class="veld-fout" role="alert">{{ $message }}</p>
    @enderror
</section>
