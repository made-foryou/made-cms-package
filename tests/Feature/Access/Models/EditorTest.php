<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Models\Editor;

it('keeps two factor out of mass assignment: only its Actions write it', function (string $column): void {
    expect((new Editor)->isFillable($column))->toBeFalse();
})->with(['two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at', 'two_factor_last_used_timestep']);

it('ignores two factor in the attributes of a new editor', function (): void {
    $editor = new Editor(['name' => 'Sanne', 'two_factor_confirmed_at' => now(), 'two_factor_secret' => 'JBSWY3DPEHPK3PXP']);

    expect($editor->name)->toBe('Sanne')
        ->and($editor->two_factor_confirmed_at)->toBeNull()
        ->and($editor->two_factor_secret)->toBeNull();
});
