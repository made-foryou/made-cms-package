<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormSubmission;
use Made\CmsPackage\Tests\Fixtures\Mail\FailingTransport;
use Symfony\Component\Mailer\Exception\TransportException;

beforeEach(function (): void {
    config(['made-cms-package.forms.mail_to' => null]);
});

it('mails the submissions that wait and says how many', function (): void {
    Notification::fake();
    FormSubmission::factory()->for(Form::factory()->open()->mailingTo('info@example.org'))->count(2)->create(['next_attempt_at' => now()->subMinute()]);

    $this->artisan('made-cms:forms:mail')
        ->expectsOutputToContain('2 inzendingen gemaild.')
        ->doesntExpectOutputToContain('niet gemaild')
        ->assertSuccessful();
});

it('says when nothing waits', function (): void {
    $this->artisan('made-cms:forms:mail')
        ->expectsOutputToContain('Geen inzendingen gemaild.')
        ->assertSuccessful();
});

it('says how many still wait, and when the round stopped because the mail server cannot be reached', function (): void {
    Mail::extend('failing', fn (): FailingTransport => new FailingTransport(new TransportException('Connection refused.')));
    config(['mail.mailers.failing' => ['transport' => 'failing'], 'mail.default' => 'failing']);
    FormSubmission::factory()->for(Form::factory()->open()->mailingTo('info@example.org'))->count(2)->create(['next_attempt_at' => now()->subMinute()]);

    $this->artisan('made-cms:forms:mail')
        ->expectsOutputToContain('1 inzending kon niet worden gemaild; het CMS probeert het later opnieuw.')
        ->expectsOutputToContain('De mailserver is niet te bereiken; de rest wacht op de volgende ronde.')
        ->assertSuccessful();
});
