<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\ResolveLink;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Forms\Data\FormKey;
use Made\CmsPackage\Forms\Enums\AfterSending;
use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Events\FormSubmitted;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormField;
use Made\CmsPackage\Forms\Models\FormSubmission;

/**
 * A contact form: naam (required), e-mailadres (twice), onderwerp (something else too) and bericht, in that order.
 *
 * @param  array<string, mixed>  $attributes
 */
function visitorForm(array $attributes = [], string $key = 'contact'): Form
{
    $form = Form::factory()->open()->withKey($key)->create(['confirms' => false, ...$attributes]);
    FormField::factory()->for($form)->withKey('naam')->atPosition(0)->create(['label' => 'Naam', 'required' => true]);
    FormField::factory()->for($form)->withKey('e-mailadres')->atPosition(1)->create(['label' => 'E-mailadres', 'kind' => FieldKind::Email, 'settings' => ['confirm' => true]]);
    FormField::factory()->for($form)->withKey('onderwerp')->atPosition(2)->create(['label' => 'Onderwerp', 'kind' => FieldKind::Choice, 'settings' => ['options' => ['Een vraag', 'Een offerte'], 'other' => true]]);
    FormField::factory()->for($form)->withKey('bericht')->atPosition(3)->create(['label' => 'Bericht', 'kind' => FieldKind::LongText, 'settings' => ['max_length' => 20]]);

    return $form;
}

/**
 * The page of a site with the form on it, twice when a place is given.
 */
function pageWithForm(string $template = '<x-made-cms::form key="contact" />'): void
{
    Route::middleware('web')->get('/contact', fn (): string => Blade::render($template));
}

/**
 * @param  array<string, mixed>  $sent
 */
function submitForm(array $sent, string $key = 'contact', string $page = '/contact'): TestResponse
{
    return test()->post("/made-cms/site/forms/{$key}", ['_page' => $page] + $sent);
}

/**
 * @param  array<string, mixed>  $sent
 */
function submitFormAsJson(array $sent, string $key = 'contact'): TestResponse
{
    return test()->postJson("/made-cms/site/forms/{$key}", ['_page' => '/contact', ...$sent]);
}

beforeEach(function (): void {
    Event::fake([FormSubmitted::class]);
});

it('takes what a visitor sends and thanks them once, in place of the form', function (): void {
    visitorForm();
    pageWithForm();

    submitForm(['naam' => 'Robin', '_token' => 'x', '_place' => ''])->assertHeader('Location', '/contact#made-cms-form-contact');

    expect(FormSubmission::query()->sole())
        ->answers->toBeStoredAs(['naam' => 'Robin', 'e-mailadres' => null, 'onderwerp' => null, 'bericht' => null])
        ->sent_from->toBe('/contact');

    $this->get('/contact')->assertSee('id="made-cms-form-contact"', false)->assertSee('role="status"', false)->assertSee('Bedankt! Je formulier is verstuurd.')->assertDontSee('<form', false);
    $this->get('/contact')->assertSee('<form', false)->assertDontSee('Bedankt!');
});

it('thanks with the text of the form itself, escaped and with its lines', function (): void {
    visitorForm(['thanks_message' => "Dank je <b>wel</b>!\nTot gauw."]);
    pageWithForm();

    submitForm(['naam' => 'Robin']);

    $this->get('/contact')->assertSee('Dank je &lt;b&gt;wel&lt;/b&gt;!<br />', false)->assertSee('Tot gauw.');
});

it('sends the visitor to the page of the form', function (): void {
    $page = Page::factory()->published()->at('/bedankt')->create();
    visitorForm(['after_sending' => AfterSending::Page, 'thanks_link_id' => ResolveLink::run(LinkTarget::page($page->id))->id]);

    submitForm(['naam' => 'Robin'])->assertHeader('Location', '/bedankt');
    submitFormAsJson(['naam' => 'Robin'])->assertOk()->assertExactJson(['redirect' => '/bedankt']);
});

it('thanks at the form when a visitor cannot open the page', function (): void {
    $page = Page::factory()->at('/bedankt')->create();
    visitorForm(['after_sending' => AfterSending::Page, 'thanks_link_id' => ResolveLink::run(LinkTarget::page($page->id))->id]);
    pageWithForm();

    submitForm(['naam' => 'Robin'])->assertHeader('Location', '/contact#made-cms-form-contact');
    $this->get('/contact')->assertSee('Bedankt! Je formulier is verstuurd.');
    submitFormAsJson(['naam' => 'Robin'])->assertOk()->assertExactJson(['thanks' => 'Bedankt! Je formulier is verstuurd.']);
});

it('goes back to the first field that refuses its answer, with every sentence and what was typed', function (): void {
    visitorForm();
    pageWithForm();

    submitForm(['naam' => '', 'e-mailadres' => ['address' => 'robin@example.org', 'again' => 'rob@example.org'], 'onderwerp' => ['option' => 'Een offerte'], 'bericht' => 'Dit <b>bericht</b> is te lang'])
        ->assertHeader('Location', '/contact#made-cms-field-contact--naam');

    expect(FormSubmission::query()->count())->toBe(0);

    $this->get('/contact')
        ->assertSeeInOrder(['Vul dit veld in.', 'De twee e-mailadressen zijn niet gelijk.', 'Gebruik hoogstens 20 tekens.'])
        ->assertSee('value="rob@example.org"', false)
        ->assertSee('Dit &lt;b&gt;bericht&lt;/b&gt; is te lang', false)
        ->assertSee('aria-invalid="true"', false);

    $this->get('/contact')->assertDontSee('Vul dit veld in.')->assertDontSee('rob@example.org');
});

it('goes back to the input the sentence is about', function (array $sent, string $fragment): void {
    visitorForm();

    submitForm(['naam' => 'Robin', ...$sent])->assertHeader('Location', '/contact#made-cms-field-contact--'.$fragment);
})->with([
    'the address itself' => [['e-mailadres' => ['address' => 'robin@', 'again' => 'robin@']], 'e-mailadres'],
    'the address the second time' => [['e-mailadres' => ['address' => 'robin@example.org', 'again' => '']], 'e-mailadres_again'],
    'an option that is not there' => [['onderwerp' => ['option' => 'Feest']], 'onderwerp'],
    'something else, without saying what' => [['onderwerp' => ['option' => '_other', 'other' => '']], 'onderwerp_other'],
    'something else, too long' => [['onderwerp' => ['option' => '_other', 'other' => str_repeat('a', 256)]], 'onderwerp_other'],
]);

it('takes something else a visitor wrote down without choosing it, and never drops it', function (): void {
    visitorForm();

    submitForm(['naam' => 'Robin', 'onderwerp' => ['other' => 'De zaal']])->assertHeader('Location', '/contact#made-cms-form-contact');

    expect(FormSubmission::query()->sole()->answers['onderwerp'])->toBe(['other' => 'De zaal']);
});

it('answers json with the errors as laravel does', function (): void {
    visitorForm();

    submitFormAsJson(['naam' => '', 'bericht' => 'Dit bericht is echt te lang'])
        ->assertUnprocessable()
        ->assertExactJson([
            'message' => 'Niet alles is goed ingevuld. Kijk de velden na.',
            'errors' => ['naam' => ['Vul dit veld in.'], 'bericht' => ['Gebruik hoogstens 20 tekens.']],
        ]);
});

it('answers json with the thanks', function (): void {
    visitorForm(['thanks_message' => 'Tot gauw!']);

    submitFormAsJson(['naam' => 'Robin'])->assertOk()->assertExactJson(['thanks' => 'Tot gauw!']);
});

it('keeps two forms and two places of one form apart', function (): void {
    visitorForm();
    visitorForm(key: 'proefles');
    pageWithForm('<x-made-cms::form key="contact" /><x-made-cms::form key="contact" place="voettekst" /><x-made-cms::form key="proefles" />');

    submitForm(['naam' => '', 'bericht' => 'Hallo', '_place' => 'voettekst'])->assertHeader('Location', '/contact#made-cms-field-contact--voettekst--naam');

    $html = $this->get('/contact')->assertSee('id="made-cms-field-contact--voettekst--naam_message"', false)->getContent();

    expect(substr_count($html, 'Vul dit veld in.'))->toBe(1)
        ->and(substr_count($html, 'Hallo'))->toBe(1)
        ->and(substr_count($html, '<form'))->toBe(3);
});

it('gives a visitor what they typed back when the form just closed, once', function (): void {
    visitorForm(['state' => 'closed']);
    pageWithForm();

    submitForm(['naam' => 'Robin <3', 'onderwerp' => ['option' => '_other', 'other' => 'De zaal'], 'bericht' => 'Dit bericht is echt te lang'])
        ->assertHeader('Location', '/contact#made-cms-form-contact');

    $this->get('/contact')
        ->assertSeeInOrder(['Dit formulier is net gesloten. Wat je invulde, is niet verstuurd:', 'Naam', 'Robin <3', 'Onderwerp', 'Anders: De zaal', 'Bericht', 'Dit bericht is echt te lang'])
        ->assertDontSee('E-mailadres')
        ->assertDontSee('<form', false);
    $this->get('/contact')->assertSee('Dit formulier is gesloten.')->assertDontSee('Robin');

    expect(FormSubmission::query()->count())->toBe(0);
});

it('says only that the form just closed when nothing was filled in', function (): void {
    visitorForm(['state' => 'closed']);
    pageWithForm();

    submitForm([]);

    $this->get('/contact')->assertSee('Dit formulier is net gesloten. Er is niets verstuurd.');
});

it('answers json when the form just closed', function (): void {
    visitorForm(['state' => 'closed']);

    submitFormAsJson(['naam' => 'Robin'])->assertConflict()->assertExactJson([
        'message' => 'Dit formulier is net gesloten. Wat je invulde, is niet verstuurd:',
        'answers' => [['label' => 'Naam', 'answer' => 'Robin']],
    ]);
});

it('knows no draft and no form without a key of its own, and tells them not apart', function (): void {
    visitorForm(['state' => 'draft']);

    submitForm(['naam' => 'Robin'])->assertNotFound();
    submitForm(['naam' => 'Robin'], 'bestaat-niet')->assertNotFound();

    expect(submitFormAsJson(['naam' => 'Robin'])->assertNotFound()->json('message'))
        ->toBe(submitFormAsJson(['naam' => 'Robin'], 'bestaat-niet')->assertNotFound()->json('message'));
});

it('goes back to the form with what was typed when the token expired, and keeps nothing', function (): void {
    visitorForm();
    pageWithForm();
    $this->app['env'] = 'production';

    submitForm(['naam' => 'Robin', '_token' => 'verlopen'])->assertHeader('Location', '/contact#made-cms-form-contact');

    expect(FormSubmission::query()->count())->toBe(0);

    $this->get('/contact')->assertSee('role="alert"', false)->assertSee('Deze pagina stond te lang open. Verstuur het formulier nog een keer.')->assertSee('value="Robin"', false);
    $this->get('/contact')->assertDontSee('Deze pagina stond te lang open.')->assertDontSee('Robin');
});

it('gives what was typed back when the form closed before the visitor was back at it', function (Closure $send): void {
    $form = visitorForm();
    pageWithForm();

    $send(['naam' => 'Robin', 'bericht' => 'Dit bericht is echt te lang']);
    $form->update(['state' => 'closed']);

    $this->get('/contact')
        ->assertSeeInOrder(['Dit formulier is net gesloten. Wat je invulde, is niet verstuurd:', 'Naam', 'Robin', 'Bericht', 'Dit bericht is echt te lang'])
        ->assertDontSee('<form', false);
    $this->get('/contact')->assertSee('Dit formulier is gesloten.')->assertDontSee('Robin');
})->with([
    'a field refused its answer' => [fn (array $sent) => submitForm($sent)],
    'it was sent too often' => [function (array $sent): void {
        foreach (range(1, 10) as $time) {
            submitFormAsJson(['naam' => 'Kim']);
        }

        submitForm($sent);
    }],
    'the token expired' => [function (array $sent): void {
        app()['env'] = 'production';
        submitForm(['_token' => 'verlopen'] + $sent);
    }],
]);

it('never shows what another site posted as what the visitor typed', function (string $from): void {
    visitorForm();
    pageWithForm();
    $this->app['env'] = 'production';

    $this->withHeader('Sec-Fetch-Site', $from);
    submitForm(['naam' => 'Van een andere site', '_token' => 'geraden'])->assertHeader('Location', '/contact#made-cms-form-contact');

    expect(FormSubmission::query()->count())->toBe(0);

    $this->get('/contact')->assertSee('Verstuur het formulier nog een keer.')->assertDontSee('Van een andere site');

    submitForm(['naam' => 'Van een andere site', '_token' => 'geraden']);
    Form::query()->update(['state' => 'closed']);
    $this->get('/contact')->assertSee('Dit formulier is gesloten.')->assertDontSee('Van een andere site');
})->with(['cross-site', 'same-site', 'none']);

it('takes a form from the site itself when the session is gone, as laravel does', function (): void {
    visitorForm();
    $this->app['env'] = 'production';

    $this->withHeader('Sec-Fetch-Site', 'same-origin');
    submitForm(['naam' => 'Robin', '_token' => 'verlopen'])->assertHeader('Location', '/contact#made-cms-form-contact');

    expect(FormSubmission::query()->count())->toBe(1);
});

it('answers json when the token expired, with a token that works', function (): void {
    visitorForm();
    $this->app['env'] = 'production';

    $expired = submitFormAsJson(['naam' => 'Robin'])->assertStatus(419)->assertJsonPath('message', 'Deze pagina stond te lang open. Verstuur het formulier nog een keer.');

    submitFormAsJson(['naam' => 'Robin', '_token' => $expired->json('token')])->assertOk();
});

it('leaves an expired token of another address to the site', function (): void {
    Route::middleware('web')->post('/zoeken', fn (): string => 'gevonden');
    $this->app['env'] = 'production';

    $this->post('/zoeken')->assertStatus(419);
});

it('limits how often one network sends a form, with what was typed kept', function (): void {
    visitorForm();
    visitorForm(key: 'proefles');
    pageWithForm();

    foreach (range(1, 10) as $time) {
        submitForm(['naam' => 'Robin '.$time]);
    }

    submitForm(['naam' => 'Robin 11'])->assertHeader('Location', '/contact#made-cms-form-contact');
    expect(FormSubmission::query()->count())->toBe(10);
    $this->get('/contact')->assertSee('Dit formulier is net te vaak verstuurd. Probeer het over 1 minuut nog een keer.')->assertSee('value="Robin 11"', false);

    submitFormAsJson(['naam' => 'Robin'])
        ->assertTooManyRequests()
        ->assertHeader('Retry-After')
        ->assertExactJson(['message' => 'Dit formulier is net te vaak verstuurd. Probeer het over 1 minuut nog een keer.']);

    submitFormAsJson(['naam' => 'Robin'], 'proefles')->assertOk();
    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.7'])->postJson('/made-cms/site/forms/contact', ['naam' => 'Kim'])->assertOk();
});

it('limits how often one network sends a form in an hour', function (): void {
    visitorForm();

    foreach (range(1, 6) as $round) {
        foreach (range(1, 10) as $time) {
            submitFormAsJson(['naam' => 'Robin'])->assertOk();
        }

        $this->travel(61)->seconds();
    }

    expect(submitFormAsJson(['naam' => 'Robin'])->assertTooManyRequests()->json('message'))->toBe('Dit formulier is net te vaak verstuurd. Probeer het over 54 minuten nog een keer.');
});

it('goes back only to a page of the site', function (mixed $page, string $location): void {
    visitorForm();

    test()->post('/made-cms/site/forms/contact', ['naam' => 'Robin', '_page' => $page])->assertHeader('Location', $location.'#made-cms-form-contact');
})->with([
    'a page with its query' => ['/zoeken?pagina=2&q=zaal%20huren', '/zoeken?pagina=2&q=zaal%20huren'],
    'without the anchor it stood at' => ['/contact#team', '/contact'],
    'the home page' => ['/', '/'],
    'another site' => ['https://evil.example', '/'],
    'another site without a scheme' => ['//evil.example', '/'],
    'another site with a backslash' => ['/\\evil.example', '/'],
    'a line break' => ["/contact\r\nX-Kwaad: ja", '/'],
    'a list' => [['/contact'], '/'],
    'nothing' => [null, '/'],
]);

it('keeps the path of the page without its query, and what the form has no field for out', function (): void {
    visitorForm();

    submitForm(['naam' => 'Robin', 'website' => 'van een bot'], page: '/contact?van=robin@example.org');

    expect(FormSubmission::query()->sole())->sent_from->toBe('/contact')->answers->not->toHaveKeys(['website', '_page', '_token']);
});

it('keeps what was typed out of reach of whoever reads the sessions', function (): void {
    visitorForm();

    submitForm(['naam' => '', 'bericht' => 'Geheim bericht dat te lang is']);

    expect(json_encode(session()->all()))->not->toContain('Geheim');
});

it('ignores a place no page can give', function (): void {
    visitorForm();

    submitForm(['naam' => 'Robin', '_place' => '"><script>'])->assertHeader('Location', '/contact#made-cms-form-contact');
});

it('takes a form with cached routes too', function (): void {
    visitorForm();
    cacheRoutes();

    submitForm(['naam' => 'Robin'])->assertHeader('Location', '/contact#made-cms-form-contact');
    submitForm(['naam' => 'Robin'], 'bestaat-niet')->assertNotFound();
});

it('takes a form only by its exact key, so no other spelling gets a limit of its own', function (string $key): void {
    visitorForm();

    // MySQL finds the form by each of these; the other databases by none.
    submitFormAsJson(['naam' => 'Robin'], $key)->assertNotFound();

    expect(FormSubmission::query()->count())->toBe(0)
        ->and(Route::getRoutes()->getByName('made-cms-package.forms.submit')->wheres)->toBe(['form' => FormKey::PATTERN]);
})->with(['CONTACT', 'Contact', 'contáct', 'contact%20']);

it('stands in the web group of the site, whatever the CMS screens add to theirs', function (): void {
    expect(Route::getRoutes()->getByName('made-cms-package.forms.submit')->gatherMiddleware())->toContain('web');
});

it('takes a field whose key is a number', function (): void {
    $form = Form::factory()->open()->withKey('contact')->create();
    FormField::factory()->for($form)->withKey('2027')->create(['label' => '2027', 'required' => true]);
    pageWithForm();

    submitForm(['2027' => ''])->assertHeader('Location', '/contact#made-cms-field-contact--2027');
    $this->get('/contact')->assertSee('Vul dit veld in.');
    submitForm(['2027' => 'Ja'])->assertHeader('Location', '/contact#made-cms-form-contact');
});

it('shows a draft in a page only to an editor who edits it', function (): void {
    visitorForm(['state' => 'draft']);
    Page::factory()->published()->at('/contact')->create();
    servePages(fn (): string => Blade::render('<x-made-cms::form key="contact" />'));

    $this->get('/contact')->assertOk()->assertDontSee('<form', false);
    $this->actingAs(Editor::factory()->create(), 'made-cms')->get('/contact?made-cms=edit')->assertOk()->assertSee('<form', false)->assertSee('disabled', false);
});

it('sends the visitor back within the folder an app is served from', function (): void {
    visitorForm();

    $this->withServerVariables(['SCRIPT_NAME' => '/site/index.php', 'SCRIPT_FILENAME' => '/var/www/site/index.php', 'PHP_SELF' => '/site/index.php'])
        ->post('/site/made-cms/site/forms/contact', ['naam' => 'Robin', '_page' => '/contact'])
        ->assertHeader('Location', '/site/contact#made-cms-form-contact');

    expect(FormSubmission::query()->sole()->sent_from)->toBe('/contact');
});
