<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Builders\PasskeyBuilder;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\Passkey;

it('uses the custom builder for queries of passkeys', function (): void {
    expect(Passkey::query())->toBeInstanceOf(PasskeyBuilder::class);
});

it('finds the passkeys of one editor, the newest first', function (): void {
    $this->freezeSecond();
    $editor = Editor::factory()->create();
    $old = Passkey::factory()->for($editor)->create(['created_at' => now()->subDay()]);
    $first = Passkey::factory()->for($editor)->create();
    $second = Passkey::factory()->for($editor)->create();
    Passkey::factory()->create();

    expect(Passkey::query()->ofEditor($editor->id)->newestFirst()->pluck('id')->all())->toBe([$second->id, $first->id, $old->id]);
});

it('finds a passkey by the id of its credential', function (): void {
    $passkey = Passkey::factory()->create();
    Passkey::factory()->create();

    expect(Passkey::query()->withCredentialId($passkey->credential_id)->pluck('id')->all())->toBe([$passkey->id])
        ->and(Passkey::query()->withCredentialId('AQID')->exists())->toBeFalse();
});

it('stores the record of the passkey and never shows it', function (): void {
    $passkey = Passkey::factory()->create();

    expect($passkey->toArray())->not->toHaveKeys(['record', 'credential_hash'])
        ->and(json_decode($passkey->record, true))->toHaveKey('publicKeyCredentialId', $passkey->credential_id);
});

it('goes with its editor', function (): void {
    $passkey = Passkey::factory()->create();

    $passkey->editor->delete();

    expect(Passkey::query()->whereKey($passkey->id)->exists())->toBeFalse();
});
