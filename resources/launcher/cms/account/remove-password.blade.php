{{--
    Wachtwoord verwijderen (design 5.5), once the editor confirmed it is them: what then happens, and the choice. Keeping
    the password has the focus, so a quick Enter changes nothing.
--}}
<dialog class="weghaaldialoog accountdialoog" id="made-cms-account-dialoog" aria-labelledby="made-cms-account-dialoog-kop" data-dialog data-close="{{ $dialog['closeUrl'] }}" open>
    <div class="weghaaldialoog-kop">
        <h2 id="made-cms-account-dialoog-kop">{{ $t('account.page.remove_password.title') }}</h2>
        <p class="weghaaldialoog-tekst">{{ $t('account.page.remove_password.intro') }}</p>
    </div>
    <ul class="gevolgen">
        @foreach ($dialog['consequences'] as $consequence)
            <li><span @class(['bol', $consequence['tone'] => $consequence['tone'] !== '']) aria-hidden="true"></span><span>{{ $consequence['text'] }}</span></li>
        @endforeach
    </ul>
    <div class="knoppen">
        <form method="post" action="{{ $dialog['url'] }}">
            @csrf
            @method('DELETE')
            <button type="submit" class="knop">{{ $t('account.page.remove_password.submit') }}</button>
        </form>
        <a class="tekstlink" href="{{ $dialog['closeUrl'] }}" autofocus>{{ $t('account.page.remove_password.cancel') }}</a>
    </div>
</dialog>
