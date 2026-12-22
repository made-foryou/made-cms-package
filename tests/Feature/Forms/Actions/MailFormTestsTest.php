<?php

declare(strict_types=1);

use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Made\CmsPackage\Forms\Actions\MailFormTests;
use Made\CmsPackage\Forms\Data\TestMail;
use Made\CmsPackage\Forms\Enums\MailFailure;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Notifications\TestMailNotification;
use Made\CmsPackage\Tests\Fixtures\Mail\FailingTransport;
use Symfony\Component\Mailer\Exception\TransportException;

beforeEach(function (): void {
    config(['app.url' => 'https://example.org', 'made-cms-package.forms.mail_to' => null]);
});

it('mails one test to every address an open form mails to, naming its forms', function (): void {
    Notification::fake();
    Form::factory()->open()->mailingTo('info@example.org')->withKey('contact')->create(['name' => 'Contact']);
    Form::factory()->open()->mailingTo('Info@example.org ')->withKey('zaalhuur')->create(['name' => 'Zaalhuur']);
    Form::factory()->open()->mailingTo('training@example.org')->withKey('proefles')->create(['name' => 'Proefles']);

    $mails = MailFormTests::run();

    expect($mails)->toEqual([
        new TestMail('info@example.org', ['Contact', 'Zaalhuur']),
        new TestMail('training@example.org', ['Proefles']),
    ]);
    Notification::assertSentOnDemandTimes(TestMailNotification::class, 2);
    Notification::assertSentOnDemand(TestMailNotification::class, fn (TestMailNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === 'info@example.org'
        && $notification->forms === ['Contact', 'Zaalhuur']);
});

it('mails the default address for an open form without one of its own', function (): void {
    Notification::fake();
    config(['made-cms-package.forms.mail_to' => 'website@example.org']);
    Form::factory()->open()->mailingTo(null)->create(['name' => 'Contact']);

    expect(MailFormTests::run())->toEqual([new TestMail('website@example.org', ['Contact'])]);
});

it('mails nothing for a form that is not open, or for an open form without an address', function (): void {
    Notification::fake();
    Form::factory()->mailingTo('info@example.org')->create();
    Form::factory()->closed()->mailingTo('info@example.org')->create();
    Form::factory()->open()->mailingTo(null)->create();

    expect(MailFormTests::run())->toBe([]);
    Notification::assertNothingSent();
});

it('says why a test mail did not get out, without the message of the mail server', function (): void {
    Mail::extend('failing', fn (): FailingTransport => new FailingTransport(new TransportException('Failed to authenticate on SMTP server with username "geheim"', 535)));
    config(['mail.mailers.failing' => ['transport' => 'failing'], 'mail.default' => 'failing']);
    Form::factory()->open()->mailingTo('info@example.org')->create(['name' => 'Contact']);

    expect(MailFormTests::run())->toEqual([
        new TestMail('info@example.org', ['Contact'], MailFailure::NoConnection, TransportException::class, 535),
    ]);
});

it('stops at a mail server out of reach, so it never keeps logging in', function (): void {
    Mail::extend('failing', fn (): FailingTransport => new FailingTransport(new TransportException('Failed to authenticate', 535)));
    config(['mail.mailers.failing' => ['transport' => 'failing'], 'mail.default' => 'failing']);
    Form::factory()->open()->mailingTo('info@example.org')->withKey('contact')->create(['name' => 'Contact']);
    Form::factory()->open()->mailingTo('training@example.org')->withKey('proefles')->create(['name' => 'Proefles']);

    expect(MailFormTests::run())->toEqual([
        new TestMail('info@example.org', ['Contact'], MailFailure::NoConnection, TransportException::class, 535),
        new TestMail('training@example.org', ['Proefles'], tried: false),
    ]);
});

it('tries every address, also after one failed for a reason of its own', function (): void {
    config(['mail.default' => 'weg']);
    Form::factory()->open()->mailingTo('info@example.org')->create(['name' => 'Contact']);
    Form::factory()->open()->mailingTo('training@example.org')->create(['name' => 'Proefles']);

    $mails = MailFormTests::run();

    expect($mails)->toHaveCount(2)
        ->and($mails[0]->failure)->toBe(MailFailure::Other)
        ->and($mails[1]->failure)->toBe(MailFailure::Other);
});
