<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;

beforeEach(function (): void {
    useReleaseNotes(['0.2.0' => releaseNote('2026-12-02'), '0.3.0' => releaseNote('2027-01-12', new: ['Wat is er nieuw'])]);
    runningPackage('v0.3.0');
});

it('notes the version that runs as seen and answers a script without content', function (Role $role): void {
    $editor = Editor::factory()->withRoles($role)->create();

    $this->actingAs($editor, 'made-cms')
        ->postJson('made-cms/whats-new/seen')
        ->assertNoContent()
        ->assertHeader('Cache-Control', 'no-store, private');

    expect($editor->fresh()?->whats_new_seen)->toBe('0.3.0');
})->with(Role::cases());

it('sends a plain form back where it came from', function (): void {
    $editor = Editor::factory()->create();

    $this->actingAs($editor, 'made-cms')
        ->from('/made-cms/start')
        ->post('made-cms/whats-new/seen')
        ->assertRedirect('/made-cms/start');

    expect($editor->fresh()?->whats_new_seen)->toBe('0.3.0');
});

it('sends a guest to the login page and answers a script with 401', function (): void {
    $this->post('made-cms/whats-new/seen')->assertRedirect(route('made-cms-package.login'));
    $this->postJson('made-cms/whats-new/seen')->assertUnauthorized();
});

it('is named for the screens that send it', function (): void {
    expect(route('made-cms-package.whats-new.seen', absolute: false))->toBe('/made-cms/whats-new/seen');
});
