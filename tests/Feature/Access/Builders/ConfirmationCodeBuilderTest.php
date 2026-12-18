<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Builders\ConfirmationCodeBuilder;
use Made\CmsPackage\Access\Models\ConfirmationCode;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Database\Factories\Access\ConfirmationCodeFactory;

it('uses the custom builder for confirmation code queries', function (): void {
    expect(ConfirmationCode::query())->toBeInstanceOf(ConfirmationCodeBuilder::class);
});

it('only returns codes that are neither expired nor consumed as active', function (): void {
    $active = ConfirmationCode::factory()->create();
    ConfirmationCode::factory()->expired()->create();
    ConfirmationCode::factory()->consumed()->create();

    expect(ConfirmationCode::query()->active()->orderBy('id')->pluck('id')->all())->toBe([$active->id]);
});

it('treats a code expiring exactly now as inactive', function (): void {
    $this->freezeTime();

    ConfirmationCode::factory()->create(['expires_at' => now()]);

    expect(ConfirmationCode::query()->active()->exists())->toBeFalse();
});

it('finds the codes of one editor asked for in one browser', function (): void {
    $editor = Editor::factory()->create();
    $mine = ConfirmationCode::factory()->for($editor)->create();
    ConfirmationCode::factory()->for($editor)->create(['session_hash' => hash('sha256', 'another-browser')]);
    ConfirmationCode::factory()->create();

    $found = ConfirmationCode::query()->ofEditor($editor->id)->boundTo(ConfirmationCodeFactory::BINDING)->orderBy('id')->pluck('id')->all();

    expect($found)->toBe([$mine->id]);
});

it('leaves out codes that used up their attempts and puts the newest first', function (): void {
    $older = ConfirmationCode::factory()->create();
    $newer = ConfirmationCode::factory()->create();
    ConfirmationCode::factory()->create(['attempts' => 5]);

    expect(ConfirmationCode::query()->withAttemptsBelow(5)->latestFirst()->pluck('id')->all())->toBe([$newer->id, $older->id]);
});
