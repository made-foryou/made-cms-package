<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;

it('saves the name and goes back to the card Naam, which says it once', function (Role $role): void {
    $editor = Editor::factory()->withRoles($role)->create(['name' => 'Sam de Vries']);

    $this->actingAs($editor, 'made-cms')
        ->put('made-cms/account/name', ['name' => '  Sam   van Dijk '])
        ->assertRedirect(route('made-cms-package.account').'#made-cms-naam');

    expect($editor->fresh()?->name)->toBe('Sam van Dijk');

    $this->get('made-cms/account')
        ->assertSee('<span class="deelvoet-stand" role="status" data-saved-stand><span class="bol goed" aria-hidden="true"></span>Opgeslagen</span>', false)
        ->assertSee('<h1 id="made-cms-titel">Sam van Dijk</h1>', false)
        ->assertSee('<span class="accountmenu-naam" data-slot="account-name">Sam van Dijk</span>', false);

    $this->get('made-cms/account')->assertDontSee('data-saved-stand', false);
})->with(Role::cases());

it('refuses an empty name in the card Naam and keeps the name', function (string $name): void {
    $editor = Editor::factory()->create(['name' => 'Sam de Vries']);

    $this->actingAs($editor, 'made-cms')
        ->from('/made-cms/start')
        ->put('made-cms/account/name', ['name' => $name])
        ->assertRedirect(route('made-cms-package.account').'#made-cms-naam')
        ->assertSessionHasErrors(['name' => 'Vul je naam in.']);

    expect($editor->fresh()?->name)->toBe('Sam de Vries');

    $this->get('made-cms/account')
        ->assertSee('<p class="veld-fout" id="made-cms-name-fout">Vul je naam in.</p>', false)
        ->assertSee('<span class="deelvoet-stand" data-unsaved-stand ><span class="bol let" aria-hidden="true"></span>Niet opgeslagen</span>', false);
})->with(['empty' => [''], 'only spaces' => ['   ']]);

it('refuses a name longer than the column holds', function (): void {
    $editor = Editor::factory()->create(['name' => 'Sam de Vries']);

    $this->actingAs($editor, 'made-cms')
        ->put('made-cms/account/name', ['name' => str_repeat('a', 256)])
        ->assertSessionHasErrors(['name' => 'Je naam is te lang: hoogstens 255 tekens.']);

    expect($editor->fresh()?->name)->toBe('Sam de Vries');
});

it('changes only the name of the editor who saves it', function (): void {
    $editor = Editor::factory()->create(['name' => 'Sam de Vries']);
    $other = Editor::factory()->create(['name' => 'Kim Jansen']);

    $this->actingAs($editor, 'made-cms')
        ->put('made-cms/account/name', ['name' => 'Sam van Dijk', 'editor_id' => $other->id, 'id' => $other->id])
        ->assertRedirect();

    expect($editor->fresh()?->name)->toBe('Sam van Dijk')
        ->and($other->fresh()?->name)->toBe('Kim Jansen');
});

it('sends a guest to the login page and changes nothing', function (): void {
    $this->put('made-cms/account/name', ['name' => 'Sam van Dijk'])->assertRedirect(route('made-cms-package.login'));
});
