<?php

declare(strict_types=1);

use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Made\CmsPackage\Forms\Actions\NotifyRecipient;
use Made\CmsPackage\Forms\Notifications\TestMailNotification;
use Made\CmsPackage\Support\Locale;
use Made\CmsPackage\Tests\Fixtures\Mail\FailingTransport;
use Symfony\Component\Mailer\Exception\TransportException;

it('mails an address at once, in the language of the CMS', function (): void {
    Notification::fake();
    app()->setLocale('en');

    NotifyRecipient::run('info@example.org', new TestMailNotification(['Contact'], 'Vereniging', 'example.org'));

    Notification::assertSentOnDemand(TestMailNotification::class, fn (TestMailNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === 'info@example.org'
        && $notification->locale === Locale::launcher());
});

it('lets a failure of the mail server through', function (): void {
    Mail::extend('failing', fn (): FailingTransport => new FailingTransport(new TransportException('Connection refused')));
    config(['mail.mailers.failing' => ['transport' => 'failing'], 'mail.default' => 'failing']);

    expect(fn () => NotifyRecipient::run('info@example.org', new TestMailNotification(['Contact'], 'Vereniging', 'example.org')))
        ->toThrow(TransportException::class);
});
