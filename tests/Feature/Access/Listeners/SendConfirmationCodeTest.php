<?php

declare(strict_types=1);

use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\Notification;
use Made\CmsPackage\Access\Actions\IssueConfirmationCode;
use Made\CmsPackage\Access\Data\ConfirmationCodeRequest;
use Made\CmsPackage\Access\Data\IssuedConfirmationCode;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Notifications\ConfirmationCodeNotification;

const SAFARI_ON_A_MAC = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Safari/605.1.15';

beforeEach(function (): void {
    Notification::fake();
    config([
        'app.url' => 'https://www.ttvmerwestad.nl',
        'app.name' => 'TTV Merwestad',
        'mail.from' => ['address' => 'website@example.com', 'name' => 'TTV Merwestad'],
    ]);
    $this->editor = Editor::factory()->create(['email' => 'redacteur@example.org', 'name' => 'Sanne de Vries']);
});

function issueConfirmationCode(Editor $editor, ?string $userAgent = SAFARI_ON_A_MAC): IssuedConfirmationCode
{
    $issued = IssueConfirmationCode::run(new ConfirmationCodeRequest($editor, 'binding', $userAgent));

    app(DeferredCallbackCollection::class)->invoke();

    return $issued;
}

it('mails the code to the editor once the answer is sent, in the language of the CMS', function (): void {
    IssueConfirmationCode::run(new ConfirmationCodeRequest($this->editor, 'binding', null));

    Notification::assertNothingSent();

    app(DeferredCallbackCollection::class)->invoke();

    Notification::assertSentOnDemand(
        ConfirmationCodeNotification::class,
        fn (ConfirmationCodeNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === 'redacteur@example.org'
            && $notification->firstName === 'Sanne'
            && $notification->site === 'TTV Merwestad'
            && $notification->locale === 'nl',
    );
});

it('puts the code in the subject, from the address of the site', function (): void {
    $issued = issueConfirmationCode($this->editor);
    [$first, $second] = str_split($issued->code, 3);

    Notification::assertSentOnDemand(ConfirmationCodeNotification::class, function (ConfirmationCodeNotification $notification) use ($first, $second): bool {
        $mail = $notification->toMail(new AnonymousNotifiable);

        expect($mail->subject)->toBe("{$first} {$second} bevestigt dat jij het bent")
            ->and($mail->from)->toBe(['website@example.com', 'Made CMS']);

        return true;
    });
});

it('renders the code, how long it works and where it was asked for, without a way to log in', function (): void {
    $this->travelTo(now()->setDate(2026, 11, 6)->setTime(14, 2));
    $issued = issueConfirmationCode($this->editor);
    [$first, $second] = str_split($issued->code, 3);

    Notification::assertSentOnDemand(ConfirmationCodeNotification::class, function (ConfirmationCodeNotification $notification) use ($first, $second): bool {
        $html = (string) $notification->toMail(new AnonymousNotifiable)->render();

        expect($html)->toContain('Hoi Sanne, hier is je code.')
            ->toContain($first)->toContain($second)
            ->toContain('Werkt 10 minuten, tot 14:12.')
            ->toContain('Aangevraagd op 6 november om 14:02 vanaf een Mac (Safari).')
            ->toContain('Vroeg jij dit niet aan?')
            ->not->toContain('href="https://www.ttvmerwestad.nl/made-cms/login');

        return true;
    });
});

it('sends a plain text version along', function (): void {
    $issued = issueConfirmationCode($this->editor, null);

    Notification::assertSentOnDemand(ConfirmationCodeNotification::class, function (ConfirmationCodeNotification $notification) use ($issued): bool {
        $mail = $notification->toMail(new AnonymousNotifiable);
        $text = view($mail->view['text'], $mail->data())->render();

        expect($text)->toContain('Hoi Sanne, je code om te bevestigen dat jij het bent: '.substr($issued->code, 0, 3).' '.substr($issued->code, 3))
            ->toContain('Werkt 10 minuten')
            ->not->toContain('<');

        return true;
    });
});
