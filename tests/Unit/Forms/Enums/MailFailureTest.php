<?php

declare(strict_types=1);

use Made\CmsPackage\Forms\Enums\MailFailure;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\Exception\UnexpectedResponseException;

it('calls refused only a mail the mail server turned down for good', function (): void {
    expect(MailFailure::of(new UnexpectedResponseException('Expected response code "250" but got code "550".', 550)))->toBe(MailFailure::Refused);
});

// A round stops at no_connection. A login the mail server refuses, a limit it sets and every failure of a mail service
// count as no_connection too: every next mail fails the same way, and logging in a hundred times in a round would get
// the account or the server blocked.
it('calls no connection whatever the next mail would run into as well', function (Throwable $exception): void {
    expect(MailFailure::of($exception))->toBe(MailFailure::NoConnection);
})->with([
    'the mail server cannot be reached' => [fn (): Throwable => new TransportException('Connection could not be established with host "mail.example.org:587".')],
    'the mail server is busy' => [fn (): Throwable => new UnexpectedResponseException('Expected response code "250" but got code "421".', 421)],
    'the mail server asks to slow down' => [fn (): Throwable => new UnexpectedResponseException('Expected response code "250" but got code "451".', 451)],
    'the mail server refuses the login' => [fn (): Throwable => new TransportException('Failed to authenticate on SMTP server.', 535)],
    'a mail service turns the request down' => [fn (): Throwable => new TransportException('Request to the mail service failed.', 422)],
]);

it('calls other anything that is not the mailer', function (): void {
    expect(MailFailure::of(new RuntimeException('The view cannot be found.')))->toBe(MailFailure::Other);
});
