<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Forms\Enums\AfterSending;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormField;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost', 'made-cms-package.forms.mail_to' => 'info@example.org']);
    $this->actingAs(Editor::factory()->withRoles(Role::Webmaster)->create(), 'made-cms');
});

/**
 * Whether the browser would ask before it leaves the page: what the page answers to beforeunload.
 */
function asksBeforeLeaving(): string
{
    return "() => ! window.dispatchEvent(new Event('beforeunload', { cancelable: true }))";
}

it('makes a form one question at a time, and keeps what was filled in on the way back', function (): void {
    $wizard = visit('/made-cms/forms/new');

    $wizard->assertVisible('[data-stap="1"]')
        ->assertMissing('[data-stap="2"]')
        ->assertMissing('[data-stap="3"]')
        ->assertSeeIn('[data-stapnoot]', 'Stap 1 van 3')
        ->assertChecked('input[name="start"][value="question"]')
        ->type('#made-cms-name', 'Zaalhuur & meer')
        ->type('#made-cms-purpose', 'Om je aanvraag te beantwoorden.')
        ->click('[data-stap="1"] [data-next]')
        ->assertSeeIn('[data-stapnoot]', 'Stap 2 van 3')
        ->assertSeeIn('[data-stap="2"] h2', 'Wat vraag je in Zaalhuur & meer?')
        ->assertVisible('.beginvelden[data-start="question"]')
        ->assertMissing('.beginvelden[data-start="application"]');

    // A step without a field gives the focus to its heading, so a screen reader reads on there.
    expect($wizard->script("() => document.activeElement === document.querySelector('[data-stap=\"2\"] h2')"))->toBeTrue();

    $wizard->click('[data-stap="2"] [data-back]')
        ->assertValue('#made-cms-name', 'Zaalhuur & meer')
        ->click('Een aanmelding of aanvraag')
        ->click('[data-stap="1"] [data-next]')
        ->assertVisible('.beginvelden[data-start="application"]')
        ->assertMissing('.beginvelden[data-start="question"]')
        ->click('[data-stap="2"] [data-next]')
        ->assertSeeIn('[data-stapnoot]', 'Stap 3 van 3')
        ->assertSeeIn('.bevestiging-onderwerp', 'We hebben je bericht ontvangen · Zaalhuur & meer')
        ->type('#made-cms-mail_to', 'zaal@example.org')
        ->click('[data-stap="3"] [data-back]')
        ->click('[data-stap="2"] [data-next]')
        ->assertValue('#made-cms-mail_to', 'zaal@example.org')
        ->click('Formulier aanmaken')
        ->assertSee('Zaalhuur & meer staat klaar als concept.')
        ->assertSee('4 velden. Wat bezoekers insturen, gaat straks naar zaal@example.org.')
        ->click('Naar Formulieren')
        ->assertSee('Zaalhuur & meer')
        ->assertNoJavaScriptErrors();

    $form = Form::query()->sole();
    expect($form->purpose)->toBe('Om je aanvraag te beantwoorden.')
        ->and(FormField::query()->ofForm($form->id)->count())->toBe(4);
});

it('stays on the first step without a name', function (): void {
    visit('/made-cms/forms/new')
        ->click('[data-stap="1"] [data-next]')
        ->assertVisible('[data-stap="1"]')
        ->assertMissing('[data-stap="2"]')
        ->assertNoJavaScriptErrors();
});

it('shows the field of what a visitor sees after sending, and the subject only with a confirmation', function (): void {
    $page = Page::factory()->published()->at('/bedankt')->create(['title' => 'Bedankt']);
    $wizard = visit('/made-cms/forms/new');

    $wizard->type('#made-cms-name', 'Contact')
        ->click('[data-stap="1"] [data-next]')
        ->click('[data-stap="2"] [data-next]')
        ->assertVisible('#made-cms-thanks_message')
        ->assertMissing('#made-cms-thanks_page')
        ->click('Doorsturen naar een pagina')
        ->assertMissing('#made-cms-thanks_message')
        ->assertVisible('#made-cms-thanks_page')
        ->select('#made-cms-thanks_page', (string) $page->id)
        ->click('#made-cms-confirms')
        ->assertMissing('.bevestiging-onderwerp')
        ->click('Formulier aanmaken')
        ->assertSee('Contact staat klaar als concept.')
        ->assertNoJavaScriptErrors();

    expect(Form::query()->sole())->after_sending->toBe(AfterSending::Page)->confirms->toBeFalse();
});

it('opens the step with the refusal, with everything still filled in', function (): void {
    $wizard = visit('/made-cms/forms/new');

    // An address the browser takes and no mail can go to.
    $wizard->type('#made-cms-name', 'Contact')
        ->click('[data-stap="1"] [data-next]')
        ->click('[data-stap="2"] [data-next]')
        ->type('#made-cms-mail_to', 'info@localhost')
        ->click('Formulier aanmaken')
        ->assertVisible('[data-stap="3"]')
        ->assertMissing('[data-stap="1"]')
        ->assertSee('Dit is geen e-mailadres waar mail heen kan.')
        ->assertValue('#made-cms-mail_to', 'info@localhost');

    expect($wizard->script(asksBeforeLeaving()))->toBeTrue()
        ->and(Form::query()->count())->toBe(0);

    $wizard->clear('#made-cms-mail_to')
        ->click('Formulier aanmaken')
        ->assertSee('Contact staat klaar als concept.')
        ->assertNoJavaScriptErrors();
});

it('asks before leaving once something was filled in, and not when it is taken back or sent', function (): void {
    $wizard = visit('/made-cms/forms/new');
    expect($wizard->script(asksBeforeLeaving()))->toBeFalse();

    $wizard->type('#made-cms-name', 'Contact');
    expect($wizard->script(asksBeforeLeaving()))->toBeTrue();

    $wizard->clear('#made-cms-name');
    expect($wizard->script(asksBeforeLeaving()))->toBeFalse();

    $wizard->type('#made-cms-name', 'Contact');
    // The form is sent, but the page stays: what the browser asks at that moment.
    expect($wizard->script(<<<'JS'
        () => {
            const form = document.querySelector('form[data-wizard]');
            form.addEventListener('submit', (event) => event.preventDefault());
            form.requestSubmit();

            return window.dispatchEvent(new Event('beforeunload', { cancelable: true }));
        }
    JS))->toBeTrue();

    $wizard->assertNoJavaScriptErrors();
});

it('makes one form of two clicks', function (): void {
    $wizard = visit('/made-cms/forms/new');

    $wizard->type('#made-cms-name', 'Contact')
        ->click('[data-stap="1"] [data-next]')
        ->click('[data-stap="2"] [data-next]');

    expect($wizard->script(<<<'JS'
        () => {
            const form = document.querySelector('form[data-wizard]');
            const button = form.querySelector('button[type="submit"]');
            let sent = 0;
            form.addEventListener('submit', (event) => { sent += event.defaultPrevented ? 0 : 1; event.preventDefault(); });
            button.click();
            button.click();

            return [sent, button.textContent];
        }
    JS))->toBe([1, 'Formulier wordt gemaakt…']);

    $wizard->assertNoJavaScriptErrors();
});

it('leaves the steps of a new page without the question, as before', function (): void {
    $wizard = visit('/made-cms/pages/new');
    $wizard->type('#made-cms-title', 'Jeugd');

    expect($wizard->script(asksBeforeLeaving()))->toBeFalse();
});
