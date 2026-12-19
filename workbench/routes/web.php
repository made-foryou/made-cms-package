<?php

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Route;
use Made\CmsPackage\Access\Data\UpdateMail;
use Made\CmsPackage\Access\Enums\AccountChange;
use Made\CmsPackage\Access\Notifications\AccountChangedNotification;
use Made\CmsPackage\Access\Notifications\ConfirmationCodeNotification;
use Made\CmsPackage\Access\Notifications\EmailChangeCodeNotification;
use Made\CmsPackage\Access\Notifications\EmailChangedNotification;
use Made\CmsPackage\Access\Notifications\LoginCodeNotification;
use Made\CmsPackage\Access\Notifications\SiteUpdatedNotification;
use Made\CmsPackage\Content\Collections\Collections;
use Made\CmsPackage\Content\Models\MediaFolder;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Site\Article;
use Made\CmsPackage\Http\Site\Category;
use Made\CmsPackage\Http\Site\PlannedArticle;
use Made\CmsPackage\Support\Locale;
use Made\CmsPackage\Support\ReleaseNote;
use Made\CmsPackage\Support\ReleaseNoteItem;
use Made\CmsPackage\Support\Site;

// The upload field of the CMS on a page of its own, as a host includes it, to try its moments apart from the media
// library (made-cms/media), which holds it with the crop step. Log in as an editor first; ?folder= sends the files
// into that folder, ?fotos=1 gives the field of a list of images (only photos, several at once).
Route::get('werkbank/uploadveld', fn (Request $request) => view('upload-field', [
    'folder' => MediaFolder::query()->find($request->integer('folder')),
    'photos' => $request->boolean('fotos'),
]));

// The mails of the CMS as a mail app shows them, to look at them in a browser: the login mail (design 1.10), the code
// that confirms it is you, the mail after a change of the account (design 5.14), the code for a new address (5.20), the
// mail to the old address (5.19) and the mail after an update (design 1.11–1.13), with the draft notes of 0.3.0 of the
// design. ?vorm=tekst gives the plain text that goes along.
$mail = function (LoginCodeNotification|ConfirmationCodeNotification|AccountChangedNotification|EmailChangeCodeNotification|EmailChangedNotification|SiteUpdatedNotification $notification, Request $request): mixed {
    // A notification takes the language of the CMS once it is sent, also for the words it makes in toMail(); shown
    // here, the app gets that language first.
    app()->setLocale(Locale::launcher());
    $message = $notification->toMail(new AnonymousNotifiable);

    return $request->query('vorm') === 'tekst'
        ? response(view($message->view['text'], $message->data())->render(), 200, ['Content-Type' => 'text/plain; charset=utf-8'])
        : $message->render();
};

Route::get('werkbank/mail/inlogcode', fn (Request $request) => $mail((new LoginCodeNotification(
    code: '482917',
    url: Site::url('made-cms/login/link/voorbeeld'),
    site: Site::name(),
    requestedAt: CarbonImmutable::now(),
    expiresAt: CarbonImmutable::now()->addMinutes(10),
    firstName: 'Sanne',
    userAgent: $request->userAgent(),
)), $request));

Route::get('werkbank/mail/bevestigcode', fn (Request $request) => $mail((new ConfirmationCodeNotification(
    code: '482917',
    site: Site::name(),
    requestedAt: CarbonImmutable::now(),
    expiresAt: CarbonImmutable::now()->addMinutes(10),
    firstName: 'Sanne',
    userAgent: $request->userAgent(),
)), $request));

Route::get('werkbank/mail/adrescode', fn (Request $request) => $mail((new EmailChangeCodeNotification(
    code: '482917',
    email: 'sanne@nieuw.example.org',
    site: Site::name(),
    requestedAt: CarbonImmutable::now(),
    expiresAt: CarbonImmutable::now()->addMinutes(10),
)), $request));

Route::get('werkbank/mail/adres-gewijzigd', fn (Request $request) => $mail((new EmailChangedNotification(
    previousEmail: 'sanne@example.org',
    email: 'sanne@nieuw.example.org',
    site: Site::name(),
    undoUrl: Site::url('made-cms/email/undo/voorbeeld'),
    changedAt: CarbonImmutable::now(),
    undoExpiresAt: CarbonImmutable::now()->addHours(config()->integer('made-cms-package.auth.email_undo_hours')),
    firstName: 'Sanne',
    userAgent: $request->userAgent(),
)), $request));

// ?wijziging= is one of AccountChange (password_set, two_factor_enabled, recovery_code_used, passkey_added, …); without it
// the password changed. ?aantal= is how many recovery codes the mail counts (handed out, or left after one was used; a
// used code leaves one fewer than a full set), or the passkeys left after one was removed (none by default).
Route::get('werkbank/mail/account', function (Request $request) use ($mail): mixed {
    $change = AccountChange::tryFrom($request->string('wijziging')->toString()) ?? AccountChange::PasswordChanged;
    $fullSet = config()->integer('made-cms-package.two_factor.recovery_codes');

    return $mail((new AccountChangedNotification(
        change: $change,
        site: Site::name(),
        url: Site::url('made-cms/account'),
        changedAt: CarbonImmutable::now(),
        firstName: 'Sanne',
        userAgent: $request->userAgent(),
        count: $request->integer('aantal', match ($change) {
            AccountChange::RecoveryCodeUsed => $fullSet - 1,
            AccountChange::PasskeyRemoved => 0,
            default => $fullSet,
        }),
        passkey: 'Safari op Mac',
    )), $request);
});

Route::get('werkbank/mail/update', fn (Request $request) => $mail((new SiteUpdatedNotification(
    mail: new UpdateMail('eigenaar@example.com', 'Sanne', '0.3.0', new ReleaseNote(
        version: '0.3.0',
        date: CarbonImmutable::parse('2027-01-12'),
        title: 'Je ziet zelf wat er nieuw is',
        lead: 'Vanaf nu vertelt het CMS je na elke update wat er veranderd is, in gewone taal. En rechtsboven staat je eigen accountmenu, met een thema dat bij je past.',
        announcement: 'Je ziet voortaan zelf wat er nieuw is, en je hebt een eigen accountmenu.',
        bar: null,
        new: [
            new ReleaseNoteItem('Wat is er nieuw', 'na elke update zie je één keer wat er veranderd is, op Start, bovenaan elk scherm en in de bewerkbalk. Daarna vind je het altijd terug onder het menu.', null),
            new ReleaseNoteItem('Accountmenu', 'rechtsboven op elk scherm en in de bewerkbalk op je site staan je naam, je rollen, Wat is er nieuw en Uitloggen.', null),
            new ReleaseNoteItem('Licht of donker', 'kies in het accountmenu Systeem, Licht of Donker. Je keuze geldt voor je account, op elk apparaat.', null),
        ],
        improved: ['Een verbetering.', 'Nog een verbetering.'],
        fixed: ['Een reparatie, die niet in de mail staat.'],
    )),
    site: Site::name(),
    host: Site::host(),
    url: Site::url(route('made-cms-package.whats-new', [], false)),
)), $request));

// Routes of the site go above this line: the CMS pages take every address that is left. The overview page of the news
// (MADE-249) gets a page of the articles, three to a page to show the pages, and on its first page the articles that
// are planned; a page past the last answers 404, as the site decides. Both follow ?categorie= (MADE-251), and the
// categories come along for the filter above the list.
Route::madeCms(function (Page $page) {
    $news = app(Collections::class)->ofOverviewType($page->type ?? '') === null ? null : Article::paginate(3);
    abort_if($news !== null && $news->currentPage() > $news->lastPage(), 404);

    return view('page', [
        'page' => $page,
        'news' => $news,
        'planned' => $news !== null && $news->onFirstPage() ? PlannedArticle::all() : [],
        'categories' => $news !== null ? Category::all() : [],
    ]);
});
