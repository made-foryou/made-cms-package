<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Notification;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Forms\Enums\MailFailure;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormSubmission;

beforeEach(function (): void {
    useWorkbenchSite();
    $this->actingAs(Editor::factory()->withRoles(Role::Webmaster)->create(), 'made-cms');
});

it('remembers a group the editor folded', function (): void {
    Form::factory()->open()->create();
    Form::factory()->closed()->create();

    $page = visit('/made-cms/forms');
    $page->click('#made-cms-formulieren-rest summary');
    expect($page->script(waitUntil("JSON.parse(localStorage.getItem('made-cms-pages-blocks') ?? '{}').forms_rest === false")))->toBeTrue();

    $page->refresh();

    expect($page->script(waitUntil('!document.querySelector("#made-cms-formulieren-rest details").open && document.querySelector("#made-cms-formulieren-open details").open')))->toBeTrue();
    $page->assertNoJavaScriptErrors();
});

it('mails what waits with "Opnieuw sturen" and says so at the row', function (): void {
    // A mailer that hands its mail on, or the screen offers no second try; nothing leaves the test.
    config(['mail.default' => 'smtp']);
    Notification::fake();
    $form = Form::factory()->open()->mailingTo('info@example.org')->create();
    FormSubmission::factory()->for($form)->failed(MailFailure::NoConnection)->create();

    $page = visit('/made-cms/forms');
    $page->click('.formulierrij-alarm button')
        ->assertSee('1 inzending verstuurd.')
        ->assertDontSee('wacht op verzending')
        ->assertNoJavaScriptErrors();

    expect(FormSubmission::query()->count())->toBe(0);
});
