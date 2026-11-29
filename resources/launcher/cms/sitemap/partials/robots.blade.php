{{--
    What search engines skip (design 17.12): the rules of robots.txt, the developer's first and fixed, those set in the
    CMS with "Weghalen", a plain form to add one (a refusal comes back under the path), what the CMS refuses, and
    robots.txt as robots read it. cms.js shows the field of a name of its own only when that is chosen.
--}}
<section class="kaart robotsblok" id="{{ $robots['anchor'] }}" aria-labelledby="made-cms-sitemap-robots-kop" tabindex="-1">
    <div class="robotsblok-tekst">
        <div class="robotsblok-kop">
            <h2 id="made-cms-sitemap-robots-kop">{{ $t('sitemap.screen.robots.heading') }}</h2>
            <p class="robotsblok-uitleg">{{ $t('sitemap.screen.robots.explain') }}</p>
        </div>
        @if ($robots['done'] !== null)
            <div class="melding" role="status"><span class="bol goed" aria-hidden="true"></span><span class="melding-tekst">{{ $robots['done'] }}</span></div>
        @endif
        @if ($robots['rules'] === [])
            <p class="leeg">{{ $t('sitemap.screen.robots.none') }}</p>
        @else
            <ul class="robotsregels" role="list">
                @foreach ($robots['rules'] as $rule)
                    <li @class(['robotsregel', 'vast' => $rule['fixed']])><span class="robotsregel-tekst"><span class="robotsregel-kop"><span class="robotsregel-pad">{{ $rule['path'] }}</span><span class="robotsregel-bot">{{ $rule['bot'] }}</span></span>@if ($rule['note'] !== null)<span class="robotsregel-noot">{{ $rule['note'] }}</span>@endif</span>@if ($rule['fixed'])<span class="robotsregel-herkomst">{{ $t('sitemap.screen.robots.fixed') }}</span>@elseif ($rule['removeUrl'] !== null)<form class="robotsregel-weg" method="post" action="{{ $rule['removeUrl'] }}">@csrf @method('DELETE')<input type="hidden" name="groep" value="{{ $robots['group'] }}"><button type="submit" class="knop stil" aria-label="{{ $rule['removeLabel'] }}">{{ $t('sitemap.screen.robots.remove') }}</button></form>@endif</li>
                @endforeach
            </ul>
        @endif
        <form class="formulier robotsformulier" method="post" action="{{ $robots['storeUrl'] }}">
            @csrf
            <input type="hidden" name="groep" value="{{ $robots['group'] }}">
            <h3 class="robotsformulier-kop">{{ $t('sitemap.screen.robots.add') }}</h3>
            <div class="robotsformulier-velden">
                <div @class(['veld', 'fout' => $errors->has('path')])>
                    <label for="made-cms-robots-path">{{ $t('sitemap.screen.robots.path') }}</label>
                    <input id="made-cms-robots-path" type="text" name="path" value="{{ (string) old('path', '') }}" placeholder="{{ $t('sitemap.screen.robots.path_placeholder') }}" autocomplete="off" spellcheck="false" aria-describedby="made-cms-robots-path-hint{{ $errors->has('path') ? ' made-cms-robots-path-fout' : '' }}"@error('path') aria-invalid="true"@enderror>
                    <span class="veld-hint" id="made-cms-robots-path-hint">{{ $t('sitemap.screen.robots.path_hint') }}</span>
                    @error('path')
                        <p class="veld-fout" id="made-cms-robots-path-fout">{{ $message }}</p>
                    @enderror
                </div>
                <div @class(['veld', 'fout' => $errors->has('user_agent')])>
                    <label for="made-cms-robots-bot">{{ $t('sitemap.screen.robots.bot') }}</label>
                    <select id="made-cms-robots-bot" name="user_agent" data-robots-bot="{{ $robots['own'] }}"@error('user_agent') aria-invalid="true" aria-describedby="made-cms-robots-bot-fout"@enderror>
                        @foreach ($robots['bots'] as $bot)
                            <option value="{{ $bot['value'] }}"@selected((string) old('user_agent', '*') === $bot['value'])>{{ $bot['label'] }}</option>
                        @endforeach
                    </select>
                    @error('user_agent')
                        <p class="veld-fout" id="made-cms-robots-bot-fout">{{ $message }}</p>
                    @enderror
                </div>
                <div @class(['veld', 'fout' => $errors->has('user_agent_name')]) data-robots-name>
                    <label for="made-cms-robots-name">{{ $t('sitemap.screen.robots.name') }}</label>
                    <input id="made-cms-robots-name" type="text" name="user_agent_name" value="{{ (string) old('user_agent_name', '') }}" autocomplete="off" spellcheck="false" aria-describedby="made-cms-robots-name-hint{{ $errors->has('user_agent_name') ? ' made-cms-robots-name-fout' : '' }}"@error('user_agent_name') aria-invalid="true"@enderror>
                    <span class="veld-hint" id="made-cms-robots-name-hint">{{ $t('sitemap.screen.robots.name_hint') }}</span>
                    @error('user_agent_name')
                        <p class="veld-fout" id="made-cms-robots-name-fout">{{ $message }}</p>
                    @enderror
                </div>
            </div>
            <div @class(['veld', 'fout' => $errors->has('note')])>
                <label for="made-cms-robots-note">{{ $t('sitemap.screen.robots.note') }}</label>
                <input id="made-cms-robots-note" type="text" name="note" value="{{ (string) old('note', '') }}" placeholder="{{ $t('sitemap.screen.robots.note_placeholder') }}" autocomplete="off" aria-describedby="made-cms-robots-note-hint{{ $errors->has('note') ? ' made-cms-robots-note-fout' : '' }}"@error('note') aria-invalid="true"@enderror>
                <span class="veld-hint" id="made-cms-robots-note-hint">{{ $t('sitemap.screen.robots.note_hint') }}</span>
                @error('note')
                    <p class="veld-fout" id="made-cms-robots-note-fout">{{ $message }}</p>
                @enderror
            </div>
            <div class="knoppen">
                <button type="submit" class="knop">{{ $t('sitemap.screen.robots.submit') }}</button>
                <span class="robotsformulier-noot">{{ $t('sitemap.screen.robots.submit_note') }}</span>
            </div>
        </form>
        <div class="robotsweigert">
            <span class="robotsweigert-kop">{{ $t('sitemap.screen.robots.refuses') }}</span>
            <div class="melding alarm"><span class="bol alarm" aria-hidden="true"></span><span class="melding-tekst"><strong>{{ $t('sitemap.screen.robots.refuses_whole_site') }}</strong> {{ $t('sitemap.screen.robots.refuses_whole_site_text') }}</span></div>
            <div class="melding alarm"><span class="bol alarm" aria-hidden="true"></span><span class="melding-tekst"><strong>{{ $t('sitemap.screen.robots.refuses_pages') }}</strong> {{ $t('sitemap.screen.robots.refuses_pages_text') }}</span></div>
            <span class="robotsweigert-noot">{{ $t('sitemap.screen.robots.refuses_note') }}</span>
        </div>
    </div>
    <div class="robotsblok-voorbeeld">
        <div class="sitemapbestand-voorbeeld-kop">
            <span>{{ $t('sitemap.screen.robots.preview') }}</span>
            <a class="tekstlink" href="{{ $robots['url'] }}">{{ $t('sitemap.screen.robots.open') }}</a>
        </div>
        <pre class="codeblok">{{ $robots['txt'] }}</pre>
        <span class="sitemapbestand-samenvatting">{{ $t('sitemap.screen.robots.preview_note') }}</span>
    </div>
</section>
