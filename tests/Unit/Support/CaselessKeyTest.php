<?php

declare(strict_types=1);

use Made\CmsPackage\Support\CaselessKey;

it('gives names that differ only in capitals the same key of 64 characters', function (): void {
    expect(CaselessKey::of('Jeugd'))->toBe(CaselessKey::of('JEUGD'))
        ->and(CaselessKey::of('Café'))->toBe(CaselessKey::of('CAFÉ'))
        ->and(CaselessKey::of('Jeugd'))->toMatch('/^[0-9a-f]{64}$/');
});

it('gives other names another key, also when only an accent differs', function (): void {
    expect(CaselessKey::of('Café'))->not->toBe(CaselessKey::of('Cafe'));
});
