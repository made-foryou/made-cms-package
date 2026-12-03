<?php

declare(strict_types=1);

use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Support\Defer\DeferredCallback;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Notification;
use Made\CmsPackage\Access\Actions\NoteSiteVersion;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Notifications\SiteUpdatedNotification;

beforeEach(function (): void {
    $this->app->detectEnvironment(static fn (): string => 'production');
    config(['app.url' => 'https://www.ttvmerwestad.nl', 'app.name' => 'TTV Merwestad']);

    useReleaseNotes([
        '0.2.0' => releaseNote('2026-12-02', new: ['meta' => 'Meta-overzicht']),
        '0.3.0' => releaseNote('2027-01-12', new: ['nieuw' => 'Wat is er nieuw']),
    ]);
    runningPackage('v0.3.0');

    Editor::factory()->withRoles(Role::Owner)->create(['email' => 'eigenaar@example.com', 'name' => 'Menno Tempelaar', 'whats_new_seen' => null]);
});

it('mails every owner once the answer is sent', function (): void {
    Notification::fake();

    NoteSiteVersion::run('0.3.0');

    Notification::assertNothingSent();

    app(DeferredCallbackCollection::class)->invoke();

    Notification::assertSentOnDemand(
        SiteUpdatedNotification::class,
        fn (SiteUpdatedNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === 'eigenaar@example.com'
            && $notification->mail->version === '0.3.0'
            && $notification->site === 'TTV Merwestad'
            && $notification->host === 'ttvmerwestad.nl'
            && $notification->url === 'https://www.ttvmerwestad.nl/made-cms/whats-new'
            && $notification->locale === 'nl',
    );
});

it('mails once, however often the version is noted', function (): void {
    Notification::fake();
    $this->withoutDefer();

    NoteSiteVersion::run('0.3.0');
    NoteSiteVersion::run('0.3.0');

    Notification::assertSentOnDemandTimes(SiteUpdatedNotification::class, 1);
});

it('mails an owner who did not look once, also when a version that only fixes follows', function (): void {
    useReleaseNotes([
        '0.2.0' => releaseNote('2026-12-02', new: ['meta' => 'Meta-overzicht']),
        '0.3.0' => releaseNote('2027-01-12', new: ['nieuw' => 'Wat is er nieuw']),
        '0.3.1' => releaseNote('2027-01-20', fixed: ['menu' => 'Het menu bleef staan.']),
    ]);
    Notification::fake();
    $this->withoutDefer();

    NoteSiteVersion::run('0.3.0');
    runningPackage('v0.3.1');
    NoteSiteVersion::run('0.3.1');

    Notification::assertSentOnDemandTimes(SiteUpdatedNotification::class, 1);
});

it('mails also when the answer that noted the version went wrong', function (): void {
    Notification::fake();

    NoteSiteVersion::run('0.3.0');
    app(DeferredCallbackCollection::class)->invokeWhen(fn (DeferredCallback $callback): bool => $callback->always);

    Notification::assertSentOnDemandTimes(SiteUpdatedNotification::class, 1);
});

it('writes the mail in the language of the CMS', function (): void {
    Notification::fake();
    $this->withoutDefer();
    config(['made-cms-package.launcher.locale' => 'en']);

    NoteSiteVersion::run('0.3.0');

    Notification::assertSentOnDemand(SiteUpdatedNotification::class, fn (SiteUpdatedNotification $notification): bool => $notification->locale === 'en');
});

it('goes on with the next owner when the mail to one fails, and reports it', function (): void {
    Exceptions::fake();
    $this->withoutDefer();
    Editor::factory()->withRoles(Role::Owner)->create(['email' => 'tweede@example.com', 'whats_new_seen' => null]);
    $sent = [];

    app(ChannelManager::class)->extend('mail', function () use (&$sent): object {
        return new class($sent)
        {
            /** @param  list<string>  $sent */
            public function __construct(private array &$sent) {}

            public function send(AnonymousNotifiable $notifiable, SiteUpdatedNotification $notification): void
            {
                if ($notifiable->routes['mail'] === 'eigenaar@example.com') {
                    throw new RuntimeException('De mailserver antwoordt niet.');
                }

                $this->sent[] = $notifiable->routes['mail'];
            }
        };
    });

    NoteSiteVersion::run('0.3.0');

    expect($sent)->toBe(['tweede@example.com']);
    Exceptions::assertReported(RuntimeException::class);
});

it('mails nothing outside production', function (): void {
    Notification::fake();
    $this->withoutDefer();
    $this->app->detectEnvironment(static fn (): string => 'staging');

    NoteSiteVersion::run('0.3.0');

    Notification::assertNothingSent();
});
