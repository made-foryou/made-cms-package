<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Made\CmsPackage\Access\Actions\CreateEditor;
use Made\CmsPackage\Access\Data\NewEditor;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Enums\Theme;
use Made\CmsPackage\Access\Events\EditorCreated;
use Made\CmsPackage\Access\Exceptions\EditorAlreadyExists;
use Made\CmsPackage\Access\Exceptions\RolesRejected;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\EmailChange;

it('creates an editor with a hashed password', function (): void {
    $editor = CreateEditor::run(new NewEditor(email: 'menno@made-foryou.nl', name: 'Menno Tempelaar', password: 'geheim-wachtwoord', roles: [Role::Admin]));

    $stored = Editor::query()->findOrFail($editor->id);

    expect($stored->email)->toBe('menno@made-foryou.nl')
        ->and($stored->name)->toBe('Menno Tempelaar')
        ->and($stored->password)->not->toBe('geheim-wachtwoord')
        ->and(Hash::check('geheim-wachtwoord', (string) $stored->password))->toBeTrue();
});

it('creates an editor without a password, who logs in with a code', function (): void {
    $editor = CreateEditor::run(new NewEditor(email: 'menno@made-foryou.nl', name: 'Menno', password: null, roles: [Role::Admin]));

    expect(Editor::query()->findOrFail($editor->id)->password)->toBeNull()
        ->and(Editor::query()->findOrFail($editor->id)->password_changed_at)->toBeNull();
});

it('notes when the password was set', function (): void {
    $this->freezeTime();

    $editor = CreateEditor::run(new NewEditor(email: 'redacteur@example.com', name: 'Redacteur', password: 'geheim-wachtwoord', roles: [Role::Admin]));

    expect(Editor::query()->findOrFail($editor->id)->password_changed_at?->getTimestamp())->toBe(now()->getTimestamp());
});

it('stores the roles once each, in the order of the roles', function (): void {
    $editor = CreateEditor::run(new NewEditor(
        email: 'menno@made-foryou.nl',
        name: 'Menno',
        password: null,
        roles: [Role::Owner, Role::SeoSpecialist, Role::Owner],
    ));

    expect(Editor::query()->findOrFail($editor->id)->roles->all())->toBe([Role::SeoSpecialist, Role::Owner]);
});

it('refuses an editor without a role', function (): void {
    expect(fn () => CreateEditor::run(new NewEditor(email: 'menno@made-foryou.nl', name: 'Menno', password: null, roles: [])))
        ->toThrow(RolesRejected::class);

    expect(Editor::query()->count())->toBe(0);
});

it('stores the e-mail address trimmed and in lower case', function (): void {
    $editor = CreateEditor::run(new NewEditor(email: '  Menno@Made-ForYou.nl ', name: 'Menno', password: null, roles: [Role::Admin]));

    expect($editor->email)->toBe('menno@made-foryou.nl');
});

it('refuses a second editor with the same e-mail address', function (): void {
    Editor::factory()->create(['email' => 'menno@made-foryou.nl']);

    expect(fn () => CreateEditor::run(new NewEditor(email: 'MENNO@made-foryou.nl', name: 'Menno', password: null, roles: [Role::Admin])))
        ->toThrow(EditorAlreadyExists::class);

    expect(Editor::query()->count())->toBe(1);
});

it('refuses the old address of a change that can still be undone', function (): void {
    EmailChange::factory()->confirmed()->create(['previous_email' => 'old@example.org']);

    expect(fn () => CreateEditor::run(new NewEditor(email: 'Old@example.org', name: 'Someone', password: null, roles: [Role::Admin])))
        ->toThrow(EditorAlreadyExists::class);
});

it('dispatches an event for the new editor', function (): void {
    Event::fake([EditorCreated::class]);

    $editor = CreateEditor::run(new NewEditor(email: 'menno@made-foryou.nl', name: 'Menno', password: null, roles: [Role::Admin]));

    Event::assertDispatched(EditorCreated::class, fn (EditorCreated $event): bool => $event->editor->is($editor));
});

it('starts a new editor at the version that runs, as having seen its notes', function (): void {
    useReleaseNotes(['0.2.0' => releaseNote('2026-12-02'), '0.3.0' => releaseNote('2027-01-12', new: ['Wat is er nieuw'])]);
    runningPackage('v0.3.0');

    $editor = CreateEditor::run(new NewEditor(email: 'redacteur@example.com', name: 'Redacteur', password: null, roles: [Role::ContentManager]));

    expect(Editor::query()->findOrFail($editor->id)->whats_new_seen)->toBe('0.3.0');
});

it('starts a new editor without a version when there are no notes', function (): void {
    useReleaseNotes([]);

    $editor = CreateEditor::run(new NewEditor(email: 'redacteur@example.com', name: 'Redacteur', password: null, roles: [Role::ContentManager]));

    expect(Editor::query()->findOrFail($editor->id)->whats_new_seen)->toBeNull();
});

it('starts a new editor at the theme of the computer, also on the model it gives back', function (): void {
    $editor = CreateEditor::run(new NewEditor(email: 'redacteur@example.com', name: 'Redacteur', password: null, roles: [Role::ContentManager]));

    expect($editor->theme)->toBe(Theme::System)
        ->and(Editor::query()->findOrFail($editor->id)->theme)->toBe(Theme::System);
});
