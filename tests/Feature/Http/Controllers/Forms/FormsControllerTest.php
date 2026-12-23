<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Enums\MailFailure;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormField;
use Made\CmsPackage\Forms\Models\FormSetupKey;
use Made\CmsPackage\Forms\Models\FormSubmission;
use Made\CmsPackage\Forms\Models\FormTally;
use Made\CmsPackage\Tests\Fixtures\Mail\FailingTransport;
use Symfony\Component\Mailer\Exception\TransportException;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost', 'made-cms-package.forms.mail_to' => 'info@example.org', 'mail.default' => 'smtp']);
    $this->travelTo('2026-12-22 12:00:00');
});

function formsScreen(Role $role = Role::Webmaster): string
{
    return (string) test()->actingAs(Editor::factory()->withRoles($role)->create(), 'made-cms')
        ->get('made-cms/forms')
        ->assertOk()
        ->getContent();
}

/**
 * The row of a form as a visitor of the screen reads it: its text on one line.
 */
function formRow(string $html, Form $form): string
{
    $row = str($html)->after('id="made-cms-formulier-'.$form->id.'"')->after('>')->before('</li>')->value();

    return trim((string) preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($row))));
}

it('opens for the roles that hold the screen only', function (Role $role, int $status): void {
    $form = Form::factory()->create();
    $this->actingAs(Editor::factory()->withRoles($role)->create(), 'made-cms');

    $this->get('made-cms/forms')->assertStatus($status);
    $this->post('made-cms/forms/'.$form->id.'/resend')->assertStatus($status === 200 ? 302 : $status);
})->with([
    'admin' => [Role::Admin, 200],
    'webmaster' => [Role::Webmaster, 200],
    'content manager' => [Role::ContentManager, 403],
    'seo specialist' => [Role::SeoSpecialist, 403],
    'owner' => [Role::Owner, 403],
]);

it('says what a form is while there is none, with the way to make one', function (): void {
    $html = formsScreen();

    expect(substr_count($html, 'Nieuw formulier</a>'))->toBe(1)
        ->and($html)
        ->toContain('Nog geen formulieren')
        ->toContain('Met een formulier sturen bezoekers je iets via je site')
        ->toContain('<a class="knop" href="/made-cms/forms/new">Nieuw formulier</a>')
        ->not->toContain('de bouwer van je site')
        ->not->toContain('class="stand"')
        ->not->toContain('pages.js');
});

it('shows how the forms stand in three numbers', function (): void {
    $open = Form::factory()->open()->create();
    Form::factory()->closed()->create();
    Form::factory()->count(2)->create();
    FormTally::factory()->for($open)->create(['day' => '2026-12-02', 'count' => 5]);
    FormTally::factory()->for($open)->create(['day' => '2026-11-30', 'count' => 9]);
    FormSubmission::factory()->for($open)->failed(MailFailure::NoConnection)->create();

    preg_match_all('/standkaart-(?:getal|tekst|sub)">([^<]*)</', formsScreen(), $cards);

    expect($cards[1])->toBe([
        '1', 'formulier open', '1 gesloten, 2 concepten',
        '5', 'inzendingen in december', 'van 1 formulier',
        '1', 'vraagt aandacht', 'mail wacht',
    ]);
});

it('says of an open form what it takes, how much came in and what happens then', function (): void {
    $form = Form::factory()->open()->mailingTo('training@example.org')->create(['name' => 'Proefles & meer']);
    FormField::factory()->for($form)->create(['kind' => FieldKind::Email, 'settings' => []]);
    FormTally::factory()->for($form)->create(['count' => 12, 'last_at' => '2026-12-21 10:00:00']);

    expect(formRow(formsScreen(), $form))
        ->toBe('Proefles & meer 1 veld 12 inzendingen laatste gisteren Open Daarna Mail naar training@example.org Bevestiging naar de inzender');
});

it('groups the open forms apart from the closed ones and the drafts, each with where it comes from', function (): void {
    $maker = Editor::factory()->create(['name' => 'Robin Jansen']);
    $open = Form::factory()->open()->create();
    $closed = Form::factory()->closed()->create(['name' => 'Kamp', 'closed_at' => '2026-09-01 10:00:00']);
    $draft = Form::factory()->create(['name' => 'Enquête', 'created_by' => $maker->id, 'created_at' => '2026-12-03 09:00:00']);
    $fromCode = Form::factory()->withKey('contact')->create(['name' => 'Contact']);
    FormSetupKey::factory()->withKey('contact')->create(['form_id' => $fromCode->id]);

    $html = formsScreen();

    expect(str($html)->after('data-block="forms_open"')->before('data-block="forms_rest"')->value())->toContain('made-cms-formulier-'.$open->id.'"')->not->toContain('made-cms-formulier-'.$closed->id.'"')
        ->and(formRow($html, $open))->toContain('Nog geen inzendingen')
        ->and(formRow($html, $closed))->toContain('gesloten sinds 1 september')
        ->and(formRow($html, $draft))->toContain('gemaakt door Robin Jansen op 3 december')->not->toContain('inzendingen')
        ->and(formRow($html, $fromCode))->toContain('uit de code van je site');
});

it('has no button or link that leads nowhere yet', function (): void {
    $form = Form::factory()->open()->create();
    $html = formsScreen();

    expect(str($html)->after('id="made-cms-formulier-'.$form->id.'"')->before('</li>')->value())
        ->not->toContain('<a ')->not->toContain('<button');
});

it('leads to Nieuw formulier above the forms', function (): void {
    Form::factory()->open()->create();
    $html = formsScreen();

    expect(substr_count($html, 'Nieuw formulier</a>'))->toBe(1)
        ->and(str($html)->before('id="made-cms-formulieren-open"')->value())->toContain('<a class="knop" href="/made-cms/forms/new">Nieuw formulier</a>');
});

it('says which mail waits, since when and why, with a button to try now', function (MailFailure $failure, string $reason): void {
    $form = Form::factory()->open()->mailingTo('info@example.org')->create();
    FormSubmission::factory()->for($form)->failed($failure)->count(2)->create(['last_attempt_at' => '2026-12-22 11:55:00']);

    $html = formsScreen();

    expect(formRow($html, $form))->toContain('2 inzendingen wachten op verzending. De laatste poging was vandaag om 11:55. '.$reason.' Het CMS probeert het vanzelf opnieuw.')
        ->and($html)->toContain('action="/made-cms/forms/'.$form->id.'/resend"');
})->with([
    [MailFailure::NoConnection, 'De mailserver was niet te bereiken.'],
    [MailFailure::Refused, 'De mailserver weigerde de mail.'],
    [MailFailure::NoAddress, 'Er was geen adres om naar te mailen.'],
    [MailFailure::Other, 'Het mailen mislukte.'],
]);

it('says the scheduler does not run when a submission was never tried', function (): void {
    $form = Form::factory()->open()->create();
    FormSubmission::factory()->for($form)->create(['next_attempt_at' => now()->subHour()]);

    expect(formRow(formsScreen(), $form))->toContain('1 inzending wacht op verzending. Er is nog niet geprobeerd te mailen. De planner van je site draait niet');
});

it('says an open form mails nobody, and offers no second try without an address', function (): void {
    config(['made-cms-package.forms.mail_to' => null]);
    $form = Form::factory()->open()->create();
    $waiting = Form::factory()->open()->create();
    FormSubmission::factory()->for($waiting)->failed(MailFailure::NoAddress)->create();

    $html = formsScreen();

    expect(formRow($html, $form))->toContain('Dit formulier mailt naar niemand.')
        ->and(formRow($html, $waiting))->toContain('Dit formulier mailt naar niemand. Zonder adres kan het CMS ze niet sturen.')
        ->and($html)->toContain('Er is geen standaardadres')
        ->and($html)->not->toContain('/resend"');
});

it('says where a form without an address of its own mails to', function (): void {
    Form::factory()->create();

    expect(formsScreen())->toContain('Een formulier zonder eigen adres mailt naar info@example.org.');
});

it('mails what waits at once and says so at the row', function (): void {
    Notification::fake();
    $form = Form::factory()->open()->create();
    FormSubmission::factory()->for($form)->failed(MailFailure::NoConnection)->count(2)->create();
    $this->actingAs(Editor::factory()->withRoles(Role::Webmaster)->create(), 'made-cms');

    $this->post('made-cms/forms/'.$form->id.'/resend')->assertRedirect('/made-cms/forms#made-cms-formulier-'.$form->id);

    expect(formRow((string) $this->get('made-cms/forms')->getContent(), $form))->toContain('2 inzendingen verstuurd.')->not->toContain('wachten')
        ->and(formRow((string) $this->get('made-cms/forms')->getContent(), $form))->not->toContain('verstuurd');
});

it('says so when the mail server is still out of reach, or when nothing waits any more', function (): void {
    Mail::extend('failing', fn (): FailingTransport => new FailingTransport(new TransportException('Connection refused')));
    config(['mail.mailers.failing' => ['transport' => 'failing'], 'mail.default' => 'failing']);
    $form = Form::factory()->open()->create();
    $quiet = Form::factory()->open()->create();
    FormSubmission::factory()->for($form)->failed(MailFailure::NoConnection)->create();
    $this->actingAs(Editor::factory()->withRoles(Role::Webmaster)->create(), 'made-cms');

    $this->post('made-cms/forms/'.$form->id.'/resend');
    expect(formRow((string) $this->get('made-cms/forms')->getContent(), $form))->toContain('Versturen lukte niet')->toContain('1 inzending wacht');

    $this->post('made-cms/forms/'.$quiet->id.'/resend');
    expect(formRow((string) $this->get('made-cms/forms')->getContent(), $quiet))->toContain('Er was niets meer om te versturen.');
});

it('answers 404 for a form that is not there', function (): void {
    $this->actingAs(Editor::factory()->withRoles(Role::Webmaster)->create(), 'made-cms')
        ->post('made-cms/forms/'.missingId().'/resend')
        ->assertNotFound();
});

it('warns that a mailer that keeps its mail loses what visitors send, and offers no second try', function (): void {
    $form = Form::factory()->open()->create();
    FormSubmission::factory()->for($form)->failed(MailFailure::NoConnection)->create();

    expect(formsScreen())->not->toContain('Je site verstuurt geen mail.')->toContain('/resend"');

    config(['mail.default' => 'log']);

    expect(formsScreen())->toContain('Je site verstuurt geen mail.')->not->toContain('/resend"');
});

it('claims no more than that no mail waits', function (): void {
    Form::factory()->open()->create();

    expect(formsScreen())->toContain('geen mail wacht');
});

it('says the CMS is sending already when another round has what waits', function (): void {
    $form = Form::factory()->open()->create();
    FormSubmission::factory()->for($form)->failed(MailFailure::NoConnection)->create(['claimed_until' => now()->addMinutes(5)]);
    $this->actingAs(Editor::factory()->withRoles(Role::Webmaster)->create(), 'made-cms')->post('made-cms/forms/'.$form->id.'/resend');

    expect(formRow((string) $this->get('made-cms/forms')->getContent(), $form))->toContain('Het CMS is al bezig met versturen.')->not->toContain('niets meer');
});
