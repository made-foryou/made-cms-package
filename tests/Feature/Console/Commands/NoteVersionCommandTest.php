<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\Notification;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\SiteVersion;
use Made\CmsPackage\Access\Notifications\SiteUpdatedNotification;

beforeEach(function (): void {
    useReleaseNotes([
        '0.2.0' => releaseNote('2026-12-02', new: ['meta' => 'Meta-overzicht']),
        '0.3.0' => releaseNote('2027-01-12', new: ['nieuw' => 'Wat is er nieuw']),
    ]);
    runningPackage('v0.3.0');
    $this->travelTo(CarbonImmutable::parse('2027-01-14 08:12:00'));
});

it('notes the version this site runs and says since when', function (): void {
    $this->artisan('made-cms:note-version')
        ->expectsOutputToContain('Made CMS 0.3.0 draait hier sinds 2027-01-14 08:12.')
        ->assertSuccessful();

    expect(SiteVersion::query()->version('0.3.0')->exists())->toBeTrue();
});

it('keeps the moment the site first ran the version', function (): void {
    SiteVersion::factory()->create(['version' => '0.3.0', 'first_ran_at' => CarbonImmutable::parse('2027-01-13 22:05:00')]);

    $this->artisan('made-cms:note-version')
        ->expectsOutputToContain('Made CMS 0.3.0 draait hier sinds 2027-01-13 22:05.')
        ->assertSuccessful();
});

it('mails the owners once the command is done, and only the first time', function (): void {
    Notification::fake();
    // A real run of a command ends with CommandFinished, which runs what was deferred; a test leaves it out.
    app(ConsoleKernel::class)->rerouteSymfonyCommandEvents();
    $this->app->detectEnvironment(static fn (): string => 'production');
    Editor::factory()->withRoles(Role::Owner)->create(['email' => 'eigenaar@example.com', 'whats_new_seen' => null]);

    $this->artisan('made-cms:note-version')->assertSuccessful();
    $this->artisan('made-cms:note-version')->assertSuccessful();

    Notification::assertSentOnDemandTimes(SiteUpdatedNotification::class, 1);
});

it('says so when there is no version to note', function (): void {
    useReleaseNotes([]);

    $this->artisan('made-cms:note-version')
        ->expectsOutputToContain('Geen versie met notities: er is niets te noteren.')
        ->assertSuccessful();

    expect(SiteVersion::query()->count())->toBe(0);
});
