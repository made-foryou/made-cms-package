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
use Made\CmsPackage\Forms\Data\AnsweredField;
use Made\CmsPackage\Forms\Data\ConfirmationMail;
use Made\CmsPackage\Forms\Data\Sender;
use Made\CmsPackage\Forms\Data\SubmissionMail;
use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Notifications\ConfirmationNotification;
use Made\CmsPackage\Forms\Notifications\SubmissionNotification;
use Made\CmsPackage\Forms\Notifications\TestMailNotification;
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
// mail to the old address (5.19), the mail after an update (design 1.11–1.13), with the draft notes of 0.3.0 of the
// design, the mail of a submission of a form with the confirmation to the visitor (forms, design 19.3 and 19.4) and the
// test mail of made-cms:forms --test-mail.
// ?vorm=tekst gives the plain text that goes along.
$mail = function (LoginCodeNotification|ConfirmationCodeNotification|AccountChangedNotification|EmailChangeCodeNotification|EmailChangedNotification|SiteUpdatedNotification|SubmissionNotification|ConfirmationNotification|TestMailNotification $notification, Request $request): mixed {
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

// ?naam=0 shows the mail of a visitor who gave no name; the confirmation is a fixed text of the site, without answers.
Route::get('werkbank/mail/formulier', fn (Request $request) => $mail((new SubmissionNotification(
    mail: new SubmissionMail(
        formName: 'Contact',
        fields: [
            new AnsweredField('Naam', FieldKind::ShortText, [], $request->query('naam') === '0' ? null : 'Robin Bakker'),
            new AnsweredField('E-mailadres', FieldKind::Email, [], 'r.bakker@example.com'),
            new AnsweredField('Telefoon', FieldKind::Phone, [], '06 12345678'),
            new AnsweredField('Onderwerp', FieldKind::Choice, ['options' => ['Een vraag', 'Een offerte', 'Iets anders'], 'other' => true], 'Een offerte'),
            new AnsweredField('Aantal personen', FieldKind::Number, ['min' => 1, 'max' => null, 'unit' => 'personen', 'whole' => true], 12),
            new AnsweredField('Gewenste datum', FieldKind::Date, [], '2027-03-14'),
            new AnsweredField('Je bericht', FieldKind::LongText, [], "Hallo,\n\nWe willen in maart met ons team een middag bij jullie langskomen. Kan dat op een vrijdag?\n\nGroet, Robin"),
            new AnsweredField('Houd me op de hoogte', FieldKind::Checkbox, [], true),
        ],
        sender: new Sender($request->query('naam') === '0' ? null : 'Robin Bakker', 'r.bakker@example.com'),
        receivedAt: CarbonImmutable::now()->subMinutes(3),
        pageUrl: Site::url('/contact'),
    ),
    site: Site::name(),
    host: Site::host(),
)), $request));

Route::get('werkbank/mail/formulier-bevestiging', fn (Request $request) => $mail((new ConfirmationNotification(
    mail: new ConfirmationMail(
        formName: 'Contact',
        purpose: 'We beantwoorden je vraag binnen twee werkdagen.',
        sentAt: CarbonImmutable::now(),
        replyTo: 'info@example.org',
    ),
    site: Site::name(),
    host: Site::host(),
    siteUrl: Site::url('/'),
)), $request));

// The test mail of made-cms:forms --test-mail to an address two open forms mail to.
Route::get('werkbank/mail/formulier-proef', fn (Request $request) => $mail((new TestMailNotification(
    forms: ['Contact', 'Zaalhuur'],
    site: Site::name(),
    host: Site::host(),
)), $request));

// The forms of the site as a visitor fills them in, in the style of the site (views/form.blade.php): the first one also
// a second time below, as a site does in its footer. ?formulier= is the key of a form (zaal-huren has every kind of
// field, zomerkamp is closed, vrijwilligers a draft that shows nothing); ?stijl=0 shows it without the style.
Route::get('werkbank/formulier', fn (Request $request) => view('form', [
    'key' => $request->string('formulier')->toString() ?: 'contact',
    'styled' => $request->query('stijl') !== '0',
]));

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
