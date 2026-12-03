<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Actions\CreateEditor;
use Made\CmsPackage\Access\Actions\ListUpdateMails;
use Made\CmsPackage\Access\Data\NewEditor;
use Made\CmsPackage\Access\Data\UpdateMail;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\SiteVersion;
use Made\CmsPackage\Support\ReleaseNote;
use Made\CmsPackage\Support\ReleaseNotes;

beforeEach(function (): void {
    $this->app->detectEnvironment(static fn (): string => 'production');

    useReleaseNotes([
        '0.2.0' => releaseNote('2026-12-02', new: ['meta' => 'Meta-overzicht']),
        '0.3.0' => [...releaseNote('2027-01-12', new: ['nieuw' => 'Wat is er nieuw'], improved: ['menu' => 'Het menu is sneller.']), 'title' => 'Je ziet zelf wat er nieuw is'],
    ]);
    runningPackage('v0.3.0');
});

/**
 * An owner from before Wat is er nieuw, who counts as having seen 0.2.0.
 */
function ownerFromBefore(string $email = 'eigenaar@example.com', string $name = 'Menno Tempelaar'): Editor
{
    return Editor::factory()->withRoles(Role::Owner)->create(['email' => $email, 'name' => $name, 'whats_new_seen' => null]);
}

/**
 * @return list<string>
 */
function updateMailAddresses(): array
{
    return array_map(fn (UpdateMail $mail): string => $mail->email, ListUpdateMails::run('0.3.0'));
}

it('tells an owner who did not see the version what is new in it, with their first name', function (): void {
    ownerFromBefore();

    $mails = ListUpdateMails::run('0.3.0');

    expect($mails)->toHaveCount(1)
        ->and($mails[0]->email)->toBe('eigenaar@example.com')
        ->and($mails[0]->firstName)->toBe('Menno')
        ->and($mails[0]->version)->toBe('0.3.0')
        ->and($mails[0]->news->version)->toBe('0.3.0')
        ->and($mails[0]->news->title)->toBe('Je ziet zelf wat er nieuw is');
});

it('tells every owner, also one who holds other roles, in the order they came', function (): void {
    ownerFromBefore('tweede@example.com');
    Editor::factory()->withRoles(Role::Admin, Role::Owner)->create(['email' => 'derde@example.com', 'whats_new_seen' => '0.2.0']);

    expect(updateMailAddresses())->toBe(['tweede@example.com', 'derde@example.com']);
});

it('tells no editor without the role of owner', function (Role $role): void {
    Editor::factory()->withRoles($role)->create(['whats_new_seen' => null]);

    expect(ListUpdateMails::run('0.3.0'))->toBe([]);
})->with([Role::Admin, Role::Webmaster, Role::ContentManager, Role::SeoSpecialist]);

it('tells an owner whatever the domain of their address, also one of MADE, whose own site runs the CMS too', function (): void {
    ownerFromBefore('voorbeeld@made-foryou.nl');
    ownerFromBefore('eigenaar@example.com');

    expect(updateMailAddresses())->toBe(['voorbeeld@made-foryou.nl', 'eigenaar@example.com']);
});

it('tells no owner who saw the version already', function (): void {
    Editor::factory()->withRoles(Role::Owner)->sawWhatsNew('0.3.0')->create();

    expect(ListUpdateMails::run('0.3.0'))->toBe([]);
});

it('tells no owner of a new site, who starts at the version that runs', function (): void {
    CreateEditor::run(new NewEditor(email: 'eigenaar@example.com', name: 'Menno Tempelaar', password: null, roles: [Role::Owner]));

    expect(ListUpdateMails::run('0.3.0'))->toBe([]);
});

it('never mails about a version that only fixes', function (): void {
    useReleaseNotes([
        '0.2.0' => releaseNote('2026-12-02', new: ['meta' => 'Meta-overzicht']),
        '0.2.1' => releaseNote('2026-12-09', fixed: ['menu' => 'Het menu bleef staan.']),
    ]);
    runningPackage('v0.2.1');
    ownerFromBefore();

    expect(ListUpdateMails::run('0.2.1'))->toBe([]);
});

it('tells a site that skipped versions the version it runs, with the newest news the owner did not see', function (): void {
    useReleaseNotes([
        '0.2.0' => releaseNote('2026-12-02', new: ['meta' => 'Meta-overzicht']),
        '0.3.0' => releaseNote('2027-01-12', new: ['nieuw' => 'Wat is er nieuw']),
        '0.3.1' => releaseNote('2027-01-20', fixed: ['menu' => 'Het menu bleef staan.']),
    ]);
    runningPackage('v0.3.1');
    ownerFromBefore();

    $mails = ListUpdateMails::run('0.3.1');

    expect($mails)->toHaveCount(1)
        ->and($mails[0]->version)->toBe('0.3.1')
        ->and($mails[0]->news->version)->toBe('0.3.0');
});

it('never tells again the news of a version the site ran already, after a version that only fixes', function (): void {
    useReleaseNotes([
        '0.2.0' => releaseNote('2026-12-02', new: ['meta' => 'Meta-overzicht']),
        '0.3.0' => releaseNote('2027-01-12', new: ['nieuw' => 'Wat is er nieuw']),
        '0.3.1' => releaseNote('2027-01-20', fixed: ['menu' => 'Het menu bleef staan.']),
    ]);
    SiteVersion::factory()->create(['version' => '0.3.0']);
    runningPackage('v0.3.1');
    ownerFromBefore();

    expect(ListUpdateMails::run('0.3.1'))->toBe([]);
});

it('tells the news of the version it runs, also when the site ran an older version with news the owner did not see', function (): void {
    useReleaseNotes([
        '0.2.0' => releaseNote('2026-12-02', new: ['meta' => 'Meta-overzicht']),
        '0.3.0' => releaseNote('2027-01-12', new: ['nieuw' => 'Wat is er nieuw']),
        '0.4.0' => releaseNote('2027-02-10', new: ['links' => 'Links']),
    ]);
    SiteVersion::factory()->create(['version' => '0.3.0']);
    runningPackage('v0.4.0');
    ownerFromBefore();

    $mails = ListUpdateMails::run('0.4.0');

    expect($mails)->toHaveCount(1)
        ->and($mails[0]->news->version)->toBe('0.4.0');
});

it('tells nothing about a version that no longer runs', function (): void {
    ownerFromBefore();

    expect(ListUpdateMails::run('0.2.0'))->toBe([]);
});

it('mails only in production', function (string $environment): void {
    $this->app->detectEnvironment(static fn (): string => $environment);
    ownerFromBefore();

    expect(ListUpdateMails::run('0.3.0'))->toBe([]);
})->with(['local', 'staging', 'testing']);

it('never mails from a site that runs a branch', function (): void {
    runningPackage('dev-main');
    ownerFromBefore();

    expect(ListUpdateMails::run('0.3.0'))->toBe([]);
});

it('mails nothing when the site switched the mail off', function (mixed $off): void {
    config(['made-cms-package.mail.updates' => $off]);
    ownerFromBefore();

    expect(ListUpdateMails::run('0.3.0'))->toBe([]);
})->with(['false' => [false], 'env text' => ['false'], 'zero' => [0]]);

it('reads the notes in the language of the CMS', function (): void {
    app()->instance(ReleaseNotes::class, new ReleaseNotes);
    runningPackage('v0.2.0');
    config(['made-cms-package.launcher.locale' => 'en']);
    Editor::factory()->withRoles(Role::Owner)->sawWhatsNew('0.1.0')->create();
    $title = fn (string $locale): ?string => array_find((new ReleaseNotes)->for($locale), fn (ReleaseNote $note): bool => $note->version === '0.2.0')?->title;

    expect(ListUpdateMails::run('0.2.0')[0]->news->title)->toBe($title('en'))
        ->not->toBe($title('nl'));
});
