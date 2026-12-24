<?php

declare(strict_types=1);

use Illuminate\Http\Middleware\SetCacheHeaders;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Route;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Forms\Data\FormKey;
use Made\CmsPackage\Http\Cms\AccountDialog;
use Made\CmsPackage\Http\Controllers\Access\AccountController;
use Made\CmsPackage\Http\Controllers\Access\AddPasskeyController;
use Made\CmsPackage\Http\Controllers\Access\ChooseThemeController;
use Made\CmsPackage\Http\Controllers\Access\ConfirmEmailChangeController;
use Made\CmsPackage\Http\Controllers\Access\ConfirmTwoFactorController;
use Made\CmsPackage\Http\Controllers\Access\ConfirmWithCodeController;
use Made\CmsPackage\Http\Controllers\Access\ConfirmWithPasswordController;
use Made\CmsPackage\Http\Controllers\Access\EditPageController;
use Made\CmsPackage\Http\Controllers\Access\EmailUndoConfirmController;
use Made\CmsPackage\Http\Controllers\Access\EmailUndoController;
use Made\CmsPackage\Http\Controllers\Access\LauncherAssetController;
use Made\CmsPackage\Http\Controllers\Access\LoginCodeController;
use Made\CmsPackage\Http\Controllers\Access\LoginCodeVerifyController;
use Made\CmsPackage\Http\Controllers\Access\LoginEmailController;
use Made\CmsPackage\Http\Controllers\Access\LoginLinkConfirmController;
use Made\CmsPackage\Http\Controllers\Access\LoginLinkController;
use Made\CmsPackage\Http\Controllers\Access\LoginPageController;
use Made\CmsPackage\Http\Controllers\Access\LogoutController;
use Made\CmsPackage\Http\Controllers\Access\MarkWhatsNewSeenController;
use Made\CmsPackage\Http\Controllers\Access\PasskeyLoginController;
use Made\CmsPackage\Http\Controllers\Access\PasskeyLoginOptionsController;
use Made\CmsPackage\Http\Controllers\Access\PasskeyRegistrationOptionsController;
use Made\CmsPackage\Http\Controllers\Access\PasswordLoginController;
use Made\CmsPackage\Http\Controllers\Access\RegenerateRecoveryCodesController;
use Made\CmsPackage\Http\Controllers\Access\RemovePasskeyController;
use Made\CmsPackage\Http\Controllers\Access\RemovePasswordController;
use Made\CmsPackage\Http\Controllers\Access\RenameEditorController;
use Made\CmsPackage\Http\Controllers\Access\RenamePasskeyController;
use Made\CmsPackage\Http\Controllers\Access\RequestEmailChangeController;
use Made\CmsPackage\Http\Controllers\Access\SendConfirmationCodeController;
use Made\CmsPackage\Http\Controllers\Access\SessionController;
use Made\CmsPackage\Http\Controllers\Access\SetPasswordController;
use Made\CmsPackage\Http\Controllers\Access\StartPageController;
use Made\CmsPackage\Http\Controllers\Access\TurnOffTwoFactorController;
use Made\CmsPackage\Http\Controllers\Access\TwoFactorLoginController;
use Made\CmsPackage\Http\Controllers\Access\UpcomingScreenController;
use Made\CmsPackage\Http\Controllers\Access\WhatsNewController;
use Made\CmsPackage\Http\Controllers\Content\AddPageToMenuController;
use Made\CmsPackage\Http\Controllers\Content\AddStripController;
use Made\CmsPackage\Http\Controllers\Content\AltTextsController;
use Made\CmsPackage\Http\Controllers\Content\ArticleChoicesController;
use Made\CmsPackage\Http\Controllers\Content\ChangeArticleDateController;
use Made\CmsPackage\Http\Controllers\Content\CheckLinkController;
use Made\CmsPackage\Http\Controllers\Content\CreateMediaFolderController;
use Made\CmsPackage\Http\Controllers\Content\CropMediaController;
use Made\CmsPackage\Http\Controllers\Content\DeleteCategoryController;
use Made\CmsPackage\Http\Controllers\Content\DeleteMediaController;
use Made\CmsPackage\Http\Controllers\Content\DeleteMediaFolderController;
use Made\CmsPackage\Http\Controllers\Content\DeletePageController;
use Made\CmsPackage\Http\Controllers\Content\DeleteTagController;
use Made\CmsPackage\Http\Controllers\Content\DescribeImageController;
use Made\CmsPackage\Http\Controllers\Content\DescribeLinkTargetController;
use Made\CmsPackage\Http\Controllers\Content\DestroyRedirectController;
use Made\CmsPackage\Http\Controllers\Content\DestroyRobotsRuleController;
use Made\CmsPackage\Http\Controllers\Content\DiscardDraftController;
use Made\CmsPackage\Http\Controllers\Content\DownloadMediaController;
use Made\CmsPackage\Http\Controllers\Content\DuplicatePageController;
use Made\CmsPackage\Http\Controllers\Content\ExtendRedirectController;
use Made\CmsPackage\Http\Controllers\Content\FlattenRedirectController;
use Made\CmsPackage\Http\Controllers\Content\ForwardNotFoundPathController;
use Made\CmsPackage\Http\Controllers\Content\GenerateStripTypesController;
use Made\CmsPackage\Http\Controllers\Content\IgnoreNotFoundPathController;
use Made\CmsPackage\Http\Controllers\Content\LinksController;
use Made\CmsPackage\Http\Controllers\Content\ListMediaController;
use Made\CmsPackage\Http\Controllers\Content\ListMediaFoldersController;
use Made\CmsPackage\Http\Controllers\Content\MakeRedirectPermanentController;
use Made\CmsPackage\Http\Controllers\Content\MediaLibraryController;
use Made\CmsPackage\Http\Controllers\Content\MediaLinkController;
use Made\CmsPackage\Http\Controllers\Content\MetaTagsController;
use Made\CmsPackage\Http\Controllers\Content\MoveCategoryController;
use Made\CmsPackage\Http\Controllers\Content\MoveManyMediaController;
use Made\CmsPackage\Http\Controllers\Content\MoveMediaController;
use Made\CmsPackage\Http\Controllers\Content\MovePageController;
use Made\CmsPackage\Http\Controllers\Content\MovePageInMenuController;
use Made\CmsPackage\Http\Controllers\Content\MoveStripController;
use Made\CmsPackage\Http\Controllers\Content\NewArticleController;
use Made\CmsPackage\Http\Controllers\Content\NewPageController;
use Made\CmsPackage\Http\Controllers\Content\NewsCategoriesController;
use Made\CmsPackage\Http\Controllers\Content\NewsController;
use Made\CmsPackage\Http\Controllers\Content\PagesController;
use Made\CmsPackage\Http\Controllers\Content\PageTagsController;
use Made\CmsPackage\Http\Controllers\Content\PublishArticleController;
use Made\CmsPackage\Http\Controllers\Content\PublishPageController;
use Made\CmsPackage\Http\Controllers\Content\PublishPageNowController;
use Made\CmsPackage\Http\Controllers\Content\RebuildSitemapController;
use Made\CmsPackage\Http\Controllers\Content\RedirectsController;
use Made\CmsPackage\Http\Controllers\Content\RememberMediaFolderController;
use Made\CmsPackage\Http\Controllers\Content\RemovePageFromMenuController;
use Made\CmsPackage\Http\Controllers\Content\RemoveStripController;
use Made\CmsPackage\Http\Controllers\Content\RenameCategoryController;
use Made\CmsPackage\Http\Controllers\Content\RenameMediaController;
use Made\CmsPackage\Http\Controllers\Content\RenameMediaFolderController;
use Made\CmsPackage\Http\Controllers\Content\RenameTagController;
use Made\CmsPackage\Http\Controllers\Content\ReplaceLinkController;
use Made\CmsPackage\Http\Controllers\Content\ReplaceMediaController;
use Made\CmsPackage\Http\Controllers\Content\RestoreMediaVersionController;
use Made\CmsPackage\Http\Controllers\Content\RestoreNotFoundPathController;
use Made\CmsPackage\Http\Controllers\Content\RestorePageController;
use Made\CmsPackage\Http\Controllers\Content\RestorePageVersionController;
use Made\CmsPackage\Http\Controllers\Content\RestoreStripController;
use Made\CmsPackage\Http\Controllers\Content\SavePageTagsController;
use Made\CmsPackage\Http\Controllers\Content\ScheduleArticleController;
use Made\CmsPackage\Http\Controllers\Content\SetArticleFeaturedController;
use Made\CmsPackage\Http\Controllers\Content\ShowArticleController;
use Made\CmsPackage\Http\Controllers\Content\ShowDraftController;
use Made\CmsPackage\Http\Controllers\Content\ShowMediaController;
use Made\CmsPackage\Http\Controllers\Content\ShowMediaCropController;
use Made\CmsPackage\Http\Controllers\Content\ShowMediaOriginalController;
use Made\CmsPackage\Http\Controllers\Content\ShowPageController;
use Made\CmsPackage\Http\Controllers\Content\ShowStripController;
use Made\CmsPackage\Http\Controllers\Content\ShowStripsController;
use Made\CmsPackage\Http\Controllers\Content\SitemapScreenController;
use Made\CmsPackage\Http\Controllers\Content\StartLinkCheckController;
use Made\CmsPackage\Http\Controllers\Content\StoreArticleController;
use Made\CmsPackage\Http\Controllers\Content\StoreCategoryController;
use Made\CmsPackage\Http\Controllers\Content\StorePageController;
use Made\CmsPackage\Http\Controllers\Content\StoreRedirectController;
use Made\CmsPackage\Http\Controllers\Content\StoreRobotsRuleController;
use Made\CmsPackage\Http\Controllers\Content\StripVisibilityController;
use Made\CmsPackage\Http\Controllers\Content\TakeArticleOfflineController;
use Made\CmsPackage\Http\Controllers\Content\UnscheduleArticleController;
use Made\CmsPackage\Http\Controllers\Content\UpdateAltTextController;
use Made\CmsPackage\Http\Controllers\Content\UpdateArticleBasicsController;
use Made\CmsPackage\Http\Controllers\Content\UpdateArticleListingController;
use Made\CmsPackage\Http\Controllers\Content\UpdateLinkDefaultsController;
use Made\CmsPackage\Http\Controllers\Content\UpdateMetaTagsController;
use Made\CmsPackage\Http\Controllers\Content\UpdatePageController;
use Made\CmsPackage\Http\Controllers\Content\UpdatePageMetaController;
use Made\CmsPackage\Http\Controllers\Content\UpdatePageShareImageController;
use Made\CmsPackage\Http\Controllers\Content\UpdatePageVisibilityController;
use Made\CmsPackage\Http\Controllers\Content\UpdateRedirectController;
use Made\CmsPackage\Http\Controllers\Content\UpdateSitemapPageController;
use Made\CmsPackage\Http\Controllers\Content\UpdateStripController;
use Made\CmsPackage\Http\Controllers\Content\UploadMediaController;
use Made\CmsPackage\Http\Controllers\Forms\FormsController;
use Made\CmsPackage\Http\Controllers\Forms\NewFormController;
use Made\CmsPackage\Http\Controllers\Forms\ResendFormMailController;
use Made\CmsPackage\Http\Controllers\Forms\StoreFormController;
use Made\CmsPackage\Http\Controllers\Forms\SubmitFormController;
use Made\CmsPackage\Http\Middleware\EnsureEditor;
use Made\CmsPackage\Http\Middleware\EnsurePageOfScreen;
use Made\CmsPackage\Http\Middleware\EnsurePageScreenAccess;
use Made\CmsPackage\Http\Middleware\EnsureScanAccess;
use Made\CmsPackage\Http\Middleware\EnsureScreenAccess;
use Made\CmsPackage\Http\Middleware\RequireConfirmation;
use Made\CmsPackage\Http\Middleware\SetLauncherLocale;

/** @var string $prefix */
$prefix = config('made-cms-package.routes.prefix');

/** @var list<string> $middleware */
$middleware = config('made-cms-package.routes.middleware');

Route::prefix($prefix)
    ->middleware($middleware)
    ->name('made-cms-package.')
    ->group(function (): void {
        // The launcher talks to these over fetch; the answers differ per browser, so nothing may cache them.
        Route::middleware([SetLauncherLocale::class, SetCacheHeaders::class.':no_store;private'])->group(function (): void {
            Route::get('session', SessionController::class)->name('session');
            Route::post('login/email', LoginEmailController::class)->name('login.email');
            Route::post('login/code', LoginCodeController::class)
                ->middleware(ThrottleRequests::using('made-cms-package.login-code'))
                ->name('login.code');
            Route::post('login/code/verify', LoginCodeVerifyController::class)
                ->middleware(ThrottleRequests::using('made-cms-package.login'))
                ->name('login.code.verify');
            Route::post('login/password', PasswordLoginController::class)
                ->middleware(ThrottleRequests::using('made-cms-package.password'))
                ->name('login.password');
            Route::post('login/passkey/options', PasskeyLoginOptionsController::class)
                ->middleware(ThrottleRequests::using('made-cms-package.login'))
                ->name('login.passkey.options');
            Route::post('login/passkey', PasskeyLoginController::class)
                ->middleware(ThrottleRequests::using('made-cms-package.passkey'))
                ->name('login.passkey');
            Route::post('login/two-factor', TwoFactorLoginController::class)
                ->middleware(ThrottleRequests::using('made-cms-package.two-factor'))
                ->name('login.two-factor');
            Route::post('logout', LogoutController::class)->name('logout');
        });

        Route::middleware(SetLauncherLocale::class)->group(function (): void {
            Route::get('/', LoginPageController::class)->name('login');
            Route::get('login/link/{token}', LoginLinkController::class)->name('login.link');
            Route::post('login/link/{token}', LoginLinkConfirmController::class)
                ->middleware(ThrottleRequests::using('made-cms-package.login'))
                ->name('login.link.confirm');
            // "Dit was ik niet" in the mail to the old address after a change of the address: opening it shows a button,
            // the button puts the old address back. Whoever has the old mailbox uses it, so it needs no login.
            Route::get('email/undo/{token}', EmailUndoController::class)
                ->middleware(ThrottleRequests::using('made-cms-package.login'))
                ->name('email.undo');
            Route::post('email/undo/{token}', EmailUndoConfirmController::class)
                ->middleware(ThrottleRequests::using('made-cms-package.login'))
                ->name('email.undo.confirm');

            Route::get('start', StartPageController::class)->middleware(EnsureEditor::class)->name('start');
            Route::get('whats-new', WhatsNewController::class)->middleware(EnsureEditor::class)->name('whats-new');
            Route::post('whats-new/seen', MarkWhatsNewSeenController::class)->middleware(EnsureEditor::class)->name('whats-new.seen');
            // Je account: open for every editor, without a screen of its own. The name saves in a card of its own, the
            // theme with the form the account menu uses too.
            Route::get('account', AccountController::class)->middleware(EnsureEditor::class)->name('account');
            Route::put('account/name', RenameEditorController::class)->middleware(EnsureEditor::class)->name('account.name');
            Route::put('account/theme', ChooseThemeController::class)->middleware(EnsureEditor::class)->name('account.theme');
            // Confirming it is the editor (with the password, or a code by mail tied to this browser) opens the window it
            // was for; setting or removing the password asks it first (RequireConfirmation) and logs out the other devices.
            Route::post('account/confirm/password', ConfirmWithPasswordController::class)
                ->middleware([EnsureEditor::class, ThrottleRequests::using('made-cms-package.confirm')])
                ->name('account.confirm.password');
            Route::post('account/confirm/code', SendConfirmationCodeController::class)
                ->middleware([EnsureEditor::class, ThrottleRequests::using('made-cms-package.confirm-code')])
                ->name('account.confirm.code');
            Route::post('account/confirm/code/verify', ConfirmWithCodeController::class)
                ->middleware([EnsureEditor::class, ThrottleRequests::using('made-cms-package.confirm')])
                ->name('account.confirm.code.verify');
            Route::put('account/password', SetPasswordController::class)
                ->middleware([EnsureEditor::class, RequireConfirmation::for(AccountDialog::PASSWORD), ThrottleRequests::using('made-cms-package.confirm')])
                ->name('account.password');
            Route::delete('account/password', RemovePasswordController::class)
                ->middleware([EnsureEditor::class, RequireConfirmation::for(AccountDialog::REMOVE_PASSWORD)])
                ->name('account.password.remove');
            // Two factor is turned on, managed and off in its window of Je account only, never in the launcher on a page
            // of the site: turning it on takes a code from the app for the key this browser showed.
            Route::post('account/two-factor', ConfirmTwoFactorController::class)
                ->middleware([EnsureEditor::class, RequireConfirmation::for(AccountDialog::TWO_FACTOR), ThrottleRequests::using('made-cms-package.confirm')])
                ->name('account.two-factor');
            Route::delete('account/two-factor', TurnOffTwoFactorController::class)
                ->middleware([EnsureEditor::class, RequireConfirmation::for(AccountDialog::TWO_FACTOR)])
                ->name('account.two-factor.disable');
            Route::post('account/two-factor/recovery-codes', RegenerateRecoveryCodesController::class)
                ->middleware([EnsureEditor::class, RequireConfirmation::for(AccountDialog::TWO_FACTOR)])
                ->name('account.two-factor.recovery-codes');
            // A new address asks to confirm first and gets a code; only that code, in the same browser, changes the address.
            Route::post('account/email', RequestEmailChangeController::class)
                ->middleware([EnsureEditor::class, RequireConfirmation::for(AccountDialog::EMAIL), ThrottleRequests::using('made-cms-package.email-change')])
                ->name('account.email');
            Route::post('account/email/verify', ConfirmEmailChangeController::class)
                ->middleware([EnsureEditor::class, ThrottleRequests::using('made-cms-package.confirm')])
                ->name('account.email.verify');
            // Passkeys are added and removed on Je account only, after confirming it is the editor; making one takes the
            // browser, so adding answers its script in JSON. A name changes without confirming: it changes no login.
            Route::post('account/passkeys/options', PasskeyRegistrationOptionsController::class)
                ->middleware([EnsureEditor::class, RequireConfirmation::for(AccountDialog::PASSKEY), ThrottleRequests::using('made-cms-package.passkey-registration')])
                ->name('account.passkeys.options');
            Route::post('account/passkeys', AddPasskeyController::class)
                ->middleware([EnsureEditor::class, RequireConfirmation::for(AccountDialog::PASSKEY), ThrottleRequests::using('made-cms-package.passkey-registration')])
                ->name('account.passkeys');
            Route::put('account/passkeys/{passkey}', RenamePasskeyController::class)
                ->middleware(EnsureEditor::class)
                ->whereNumber('passkey')
                ->name('account.passkeys.rename');
            Route::delete('account/passkeys/{passkey}', RemovePasskeyController::class)
                ->middleware([EnsureEditor::class, RequireConfirmation::for(AccountDialog::REMOVE_PASSKEY)])
                ->whereNumber('passkey')
                ->name('account.passkeys.remove');

            // Every screen opens at its own address; until a screen is built, it shows that it is coming. A built screen
            // leaves the loop and keeps the name screens.<screen>, which the menu links to.
            foreach (Screen::cases() as $screen) {
                if (in_array($screen, [Screen::Pages, Screen::News, Screen::Media, Screen::MetaTags, Screen::AltTexts, Screen::Links, Screen::Redirects, Screen::Sitemap, Screen::Forms], true)) {
                    continue;
                }

                Route::get($screen->value, UpcomingScreenController::class)
                    ->middleware(EnsureScreenAccess::using($screen))
                    ->defaults('screen', $screen->value)
                    ->name('screens.'.$screen->value);
            }

            // Formulieren: every form of the site with how it stands, Nieuw formulier: one form in steps that makes a draft,
            // and mailing the submissions of one that wait now.
            Route::middleware(EnsureScreenAccess::using(Screen::Forms))->group(function (): void {
                Route::get('forms', FormsController::class)->name('screens.forms');
                Route::get('forms/new', NewFormController::class)->name('forms.create');
                Route::post('forms', StoreFormController::class)->name('forms.store');
                Route::post('forms/{form}/resend', ResendFormMailController::class)->whereNumber('form')->name('forms.resend');
            });

            // Nieuws: every article of the collection of the site, in two groups that fold, with a search and filters that
            // live in the address, Nieuw bericht: one form in steps that creates a draft, and the screen of one article:
            // how it stands and its settings, a card each with a plain form, publishing, planning, taking it off the
            // site and its date in the card Publiceren, and featuring it from its row or that card. Its text is written in the edit shell
            // (EnsurePageScreenAccess). A page of the tree is not an article (EnsurePageOfScreen).
            Route::middleware(EnsureScreenAccess::using(Screen::News))->group(function (): void {
                Route::get('news', NewsController::class)->name('screens.news');
                Route::get('news/new', NewArticleController::class)->name('news.create');
                Route::post('news', StoreArticleController::class)->name('news.store');

                // Categorieën: the categories of the news in their own order, each renamed, merged, moved (pages.js, JSON)
                // or taken away from its card.
                Route::get('news/categories', NewsCategoriesController::class)->name('news.categories.index');
                Route::post('news/categories', StoreCategoryController::class)->name('news.categories.store');
                Route::put('news/categories/{category}', RenameCategoryController::class)->whereNumber('category')->name('news.categories.update');
                Route::put('news/categories/{category}/position', MoveCategoryController::class)->whereNumber('category')->name('news.categories.position');
                Route::delete('news/categories/{category}', DeleteCategoryController::class)->whereNumber('category')->name('news.categories.destroy');

                Route::middleware(EnsurePageOfScreen::using(Screen::News))->group(function (): void {
                    Route::get('news/{page}', ShowArticleController::class)->whereNumber('page')->name('news.show');
                    Route::put('news/{page}', UpdateArticleBasicsController::class)->whereNumber('page')->name('news.update');
                    Route::put('news/{page}/listing', UpdateArticleListingController::class)->whereNumber('page')->name('news.listing');
                    Route::post('news/{page}/publish', PublishArticleController::class)->whereNumber('page')->name('news.publish');
                    Route::put('news/{page}/schedule', ScheduleArticleController::class)->whereNumber('page')->name('news.schedule');
                    Route::delete('news/{page}/schedule', UnscheduleArticleController::class)->whereNumber('page')->name('news.unschedule');
                    Route::post('news/{page}/offline', TakeArticleOfflineController::class)->whereNumber('page')->name('news.offline');
                    Route::put('news/{page}/date', ChangeArticleDateController::class)->whereNumber('page')->name('news.date');
                    Route::post('news/{page}/featured', SetArticleFeaturedController::class)->whereNumber('page')->name('news.featured');
                });
            });

            // The Meta-overzicht: every page with its title and description in Google, worked through one by one with a
            // plain form that goes on to the next page.
            Route::middleware(EnsureScreenAccess::using(Screen::MetaTags))->group(function (): void {
                Route::get('meta-tags', MetaTagsController::class)->name('screens.meta-tags');
                Route::put('meta-tags/{page}', UpdateMetaTagsController::class)->whereNumber('page')->name('meta-tags.update');
            });

            // Alt-teksten: the images without an alt text, worked through one by one with a plain form that goes on to
            // the next image.
            Route::middleware(EnsureScreenAccess::using(Screen::AltTexts))->group(function (): void {
                Route::get('alt-texts', AltTextsController::class)->name('screens.alt-texts');
                Route::put('alt-texts/{media}', DescribeImageController::class)->whereNumber('media')->name('alt-texts.update');
            });

            // Links: every destination the pages link to and every page with its links, read from the address. The
            // default of a destination, a check and Vervang are plain forms that come back at a panel; a round over
            // every address goes on after the answer (StartLinkCheck).
            Route::middleware(EnsureScreenAccess::using(Screen::Links))->group(function (): void {
                Route::get('links', LinksController::class)->name('screens.links');
                Route::post('links/check', StartLinkCheckController::class)->name('links.check-all');
                Route::put('links/{link}', UpdateLinkDefaultsController::class)->whereNumber('link')->name('links.update');
                Route::post('links/{link}/check', CheckLinkController::class)->whereNumber('link')->name('links.check');
                Route::post('links/{link}/replace', ReplaceLinkController::class)->whereNumber('link')->name('links.replace');
            });

            // Redirects: the addresses where visitors found a dead door, each sent on or ignored, and the redirects of the
            // site, made, changed, extended, fixed and removed. Plain forms that come back at the panel beside the list.
            Route::middleware(EnsureScreenAccess::using(Screen::Redirects))->group(function (): void {
                Route::get('redirects', RedirectsController::class)->name('screens.redirects');
                Route::post('redirects', StoreRedirectController::class)->name('redirects.store');
                Route::put('redirects/{redirect}', UpdateRedirectController::class)->whereNumber('redirect')->name('redirects.update');
                Route::delete('redirects/{redirect}', DestroyRedirectController::class)->whereNumber('redirect')->name('redirects.destroy');
                Route::post('redirects/{redirect}/extend', ExtendRedirectController::class)->whereNumber('redirect')->name('redirects.extend');
                Route::post('redirects/{redirect}/permanent', MakeRedirectPermanentController::class)->whereNumber('redirect')->name('redirects.permanent');
                Route::post('redirects/{redirect}/flatten', FlattenRedirectController::class)->whereNumber('redirect')->name('redirects.flatten');
                Route::post('redirects/doors/{door}/forward', ForwardNotFoundPathController::class)->whereNumber('door')->name('redirects.doors.forward');
                Route::post('redirects/doors/{door}/ignore', IgnoreNotFoundPathController::class)->whereNumber('door')->name('redirects.doors.ignore');
                Route::post('redirects/doors/{door}/restore', RestoreNotFoundPathController::class)->whereNumber('door')->name('redirects.doors.restore');
            });

            // The screen of the sitemap: what Google gets and why a page is in it or not. The switch of a page, making the
            // file again and the rules of robots.txt are plain forms that come back at the page, the file or the rules.
            Route::middleware(EnsureScreenAccess::using(Screen::Sitemap))->group(function (): void {
                Route::get('sitemap', SitemapScreenController::class)->name('screens.sitemap');
                Route::post('sitemap/build', RebuildSitemapController::class)->name('sitemap.build');
                Route::put('sitemap/{page}', UpdateSitemapPageController::class)->whereNumber('page')->name('sitemap.update');
                Route::post('sitemap/robots', StoreRobotsRuleController::class)->name('sitemap.robots.store');
                Route::delete('sitemap/robots/{rule}', DestroyRobotsRuleController::class)->whereNumber('rule')->name('sitemap.robots.destroy');
            });

            // The pages screen: a block per menu of the site, a page with its basics, a new page, deleting and
            // restoring, and the tags of the pages. Plain forms; a refusal goes back to the form with the error. The tree and the other menus move a
            // page with JSON, because they read the screen again afterwards and keep the focus where the editor is.
            // An article of a collection belongs to the news screen, never to these routes (EnsurePageOfScreen).
            Route::middleware([EnsureScreenAccess::using(Screen::Pages), EnsurePageOfScreen::using(Screen::Pages)])->group(function (): void {
                Route::get('pages', PagesController::class)->name('screens.pages');
                Route::get('pages/new', NewPageController::class)->name('pages.create');
                Route::post('pages', StorePageController::class)->name('pages.store');
                Route::get('pages/{page}', ShowPageController::class)->whereNumber('page')->name('pages.show');
                Route::put('pages/{page}', UpdatePageController::class)->whereNumber('page')->name('pages.update');
                Route::put('pages/{page}/visibility', UpdatePageVisibilityController::class)->whereNumber('page')->name('pages.visibility');
                Route::put('pages/{page}/position', MovePageController::class)->whereNumber('page')->name('pages.position');
                Route::put('pages/{page}/tags', SavePageTagsController::class)->whereNumber('page')->name('pages.tags');
                Route::get('pages/tags', PageTagsController::class)->name('pages.tags.index');
                Route::put('pages/tags/{tag}', RenameTagController::class)->whereNumber('tag')->name('pages.tags.update');
                Route::delete('pages/tags/{tag}', DeleteTagController::class)->whereNumber('tag')->name('pages.tags.destroy');
                Route::post('pages/menus/{menu}', AddPageToMenuController::class)->where('menu', '[a-z][a-z0-9-]*')->name('pages.menus.add');
                Route::delete('pages/{page}/menus/{menu}', RemovePageFromMenuController::class)
                    ->whereNumber('page')
                    ->where('menu', '[a-z][a-z0-9-]*')
                    ->name('pages.menus.remove');
                Route::put('pages/{page}/menus/{menu}/position', MovePageInMenuController::class)
                    ->whereNumber('page')
                    ->where('menu', '[a-z][a-z0-9-]*')
                    ->name('pages.menus.position');
                Route::post('pages/{page}/publish-now', PublishPageNowController::class)->whereNumber('page')->name('pages.publish.now');
            });

            // What the screen of a page and the screen of an article share: how Google sees it, how a shared link
            // shows it, putting a version back, copying, deleting and restoring it. They open for an editor who opens
            // the screen of the page (PageScreen) and go back to that screen.
            Route::middleware(EnsurePageScreenAccess::class)->group(function (): void {
                Route::delete('pages/{page}', DeletePageController::class)->whereNumber('page')->name('pages.destroy');
                Route::post('pages/{page}/restore', RestorePageController::class)
                    ->whereNumber('page')
                    ->withTrashed()
                    ->name('pages.restore');
                Route::post('pages/{page}/duplicate', DuplicatePageController::class)->whereNumber('page')->name('pages.duplicate');
                Route::put('pages/{page}/meta', UpdatePageMetaController::class)->whereNumber('page')->name('pages.meta');
                Route::put('pages/{page}/share-image', UpdatePageShareImageController::class)->whereNumber('page')->name('pages.share-image');
                Route::post('pages/{page}/versions/{version:number}/restore', RestorePageVersionController::class)
                    ->scopeBindings()
                    ->whereNumber(['page', 'version'])
                    ->name('pages.versions.restore');
            });

            // The edit shell: the page in the edit mode of the site, in a frame of the CMS. It opens for an editor who
            // opens the screen of the page (PageScreen): the pages for a page of the tree, the news for an article.
            Route::middleware(EnsurePageScreenAccess::class)->group(function (): void {
                Route::get('pages/{page}/edit', EditPageController::class)->whereNumber('page')->name('pages.edit');

                // The side panel of the edit shell talks JSON, so the shell and the site in its frame stay loaded.
                Route::get('pages/{page}/strips/{strip}', ShowStripController::class)
                    ->whereNumber('page')
                    ->where('strip', '[A-Za-z0-9-]+')
                    ->name('pages.strips.show');
                Route::put('pages/{page}/strips/{strip}', UpdateStripController::class)
                    ->whereNumber('page')
                    ->where('strip', '[A-Za-z0-9-]+')
                    ->name('pages.strips.update');
                Route::put('pages/{page}/strips/{strip}/visibility', StripVisibilityController::class)
                    ->whereNumber('page')
                    ->where('strip', '[A-Za-z0-9-]+')
                    ->name('pages.strips.visibility');

                // The picker of a link asks what a destination is and which articles it can go to.
                Route::get('pages/{page}/links/target', DescribeLinkTargetController::class)->whereNumber('page')->name('pages.links.target');
                Route::get('pages/{page}/links/articles', ArticleChoicesController::class)->whereNumber('page')->name('pages.links.articles');

                // The opbouw of the edit shell: adding, moving, removing a strip and putting a removed one back. Every
                // answer holds the new list of strips, so the shell keeps its places in step with the draft.
                Route::get('pages/{page}/strips', ShowStripsController::class)->whereNumber('page')->name('pages.strips.index');
                Route::post('pages/{page}/strips', AddStripController::class)->whereNumber('page')->name('pages.strips.store');
                Route::put('pages/{page}/strips/{strip}/position', MoveStripController::class)
                    ->whereNumber('page')
                    ->where('strip', '[A-Za-z0-9-]+')
                    ->name('pages.strips.position');
                Route::delete('pages/{page}/strips/{strip}', RemoveStripController::class)
                    ->whereNumber('page')
                    ->where('strip', '[A-Za-z0-9-]+')
                    ->name('pages.strips.destroy');
                Route::post('pages/{page}/strips/{strip}/restore', RestoreStripController::class)
                    ->whereNumber('page')
                    ->where('strip', '[A-Za-z0-9-]+')
                    ->name('pages.strips.restore');

                // The bar of the edit shell talks JSON too: the state of the draft, publishing it and throwing it away.
                Route::get('pages/{page}/draft', ShowDraftController::class)->whereNumber('page')->name('pages.draft.show');
                Route::delete('pages/{page}/draft', DiscardDraftController::class)->whereNumber('page')->name('pages.draft.destroy');
                Route::post('pages/{page}/publish', PublishPageController::class)->whereNumber('page')->name('pages.publish');
            });

            // The upload field, the picker and the crop step talk JSON. They stand in the edit shell (of a page or an
            // article) and in the media library, so they open for an editor who opens one of those screens. The list
            // has an address of its own: made-cms/media is the screen of the library.
            Route::middleware(EnsureScreenAccess::using(Screen::Pages, Screen::News, Screen::Media))->group(function (): void {
                Route::get('media/files', ListMediaController::class)->name('media.files');
                Route::get('media/folders', ListMediaFoldersController::class)->name('media.folders');
                Route::put('media/chosen-folder', RememberMediaFolderController::class)->name('media.chosen-folder.update');
                Route::post('media', UploadMediaController::class)->name('media.store');
                Route::put('media/{media}/alt', UpdateAltTextController::class)->whereNumber('media')->name('media.alt.update');
                Route::get('media/{media}/crop', ShowMediaCropController::class)->whereNumber('media')->name('media.crop.show');
                Route::get('media/{media}/original', ShowMediaOriginalController::class)->whereNumber('media')->name('media.original');
                Route::post('media/{media}/crop', CropMediaController::class)->whereNumber('media')->name('media.crop.store');
                Route::put('media/{media}/name', RenameMediaController::class)->whereNumber('media')->name('media.name.update');
            });

            // The media library and managing it: the screen, a file with the pages it is used on for its side column,
            // putting files into another folder (one from the crop step, the chosen ones from the library), a new
            // version, putting the former one back, saving a file, deleting files and its folders.
            Route::middleware(EnsureScreenAccess::using(Screen::Media))->group(function (): void {
                Route::get('media', MediaLibraryController::class)->name('screens.media');
                Route::get('media/{media}', ShowMediaController::class)->whereNumber('media')->name('media.show');
                Route::put('media/{media}/move', MoveMediaController::class)->whereNumber('media')->name('media.move');
                Route::put('media/move', MoveManyMediaController::class)->name('media.move.many');
                Route::post('media/{media}/replace', ReplaceMediaController::class)->whereNumber('media')->name('media.replace');
                Route::post('media/{media}/restore', RestoreMediaVersionController::class)->whereNumber('media')->name('media.restore');
                Route::get('media/{media}/download', DownloadMediaController::class)->whereNumber('media')->name('media.download');
                Route::post('media/delete', DeleteMediaController::class)->name('media.destroy');
                Route::post('media/folders', CreateMediaFolderController::class)->name('media.folders.store');
                Route::put('media/folders/{folder}', RenameMediaFolderController::class)->whereNumber('folder')->name('media.folders.update');
                Route::delete('media/folders/{folder}', DeleteMediaFolderController::class)->whereNumber('folder')->name('media.folders.destroy');
            });

            // The scan of the site writes code into it: only for an admin at APP_ENV=local, whatever its panel shows.
            Route::middleware(EnsureScanAccess::class)->group(function (): void {
                Route::post('scan/strip-types', GenerateStripTypesController::class)->name('scan.strip-types.store');
            });
        });
    });

// What a visitor sends with a form on the site: in the web group of the site, whatever the CMS screens add to theirs, as
// it needs the session and the token of the page. A form that is not there answers as a draft does.
Route::prefix($prefix)
    ->middleware('web')
    ->name('made-cms-package.')
    ->group(function (): void {
        Route::post('site/forms/{form:key}', SubmitFormController::class)
            // Only the key as the CMS makes it: MySQL finds the form by another spelling too (CONTACT), and each spelling
            // would get a limit of its own.
            ->where('form', FormKey::PATTERN)
            ->middleware(ThrottleRequests::using('made-cms-package.form'))
            ->missing(static fn () => abort(404))
            ->name('forms.submit');
    });

// Static launcher assets load on every host page, so they run without middleware: no session, no cookies. The lasting
// link of a file of the media library is for anyone too: it only sends the visitor to the address the file has now.
Route::prefix($prefix)
    ->name('made-cms-package.')
    ->group(function (): void {
        Route::get('launcher/{asset}', LauncherAssetController::class)->name('launcher.asset');
        Route::get('file/{ulid}/{name?}', MediaLinkController::class)->where('ulid', '[0-9a-z]{26}')->name('media.link');
    });
