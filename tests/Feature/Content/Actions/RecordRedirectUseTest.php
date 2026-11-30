<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Actions\RecordRedirectUse;
use Made\CmsPackage\Content\Models\Redirect;

it('notes when a redirect was used, at most once a day, without changing it', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-11-30 09:00:00'));
    $redirect = Redirect::factory()->create();
    $updated = $redirect->refresh()->updated_at->toDateTimeString();

    expect(RecordRedirectUse::run($redirect->id))->toBeTrue();

    $this->travelTo(CarbonImmutable::parse('2026-11-30 23:59:00'));
    expect(RecordRedirectUse::run($redirect->id))->toBeFalse()
        ->and($redirect->refresh()->last_used_at?->toDateTimeString())->toBe('2026-11-30 09:00:00');

    $this->travelTo(CarbonImmutable::parse('2026-12-01 00:01:00'));
    expect(RecordRedirectUse::run($redirect->id))->toBeTrue()
        ->and($redirect->refresh()->last_used_at?->toDateTimeString())->toBe('2026-12-01 00:01:00')
        ->and($redirect->updated_at->toDateTimeString())->toBe($updated);
});

it('notes nothing for an editor in the edit mode', function (): void {
    $redirect = Redirect::factory()->create();

    expect(RecordRedirectUse::run($redirect->id, editing: true))->toBeFalse()
        ->and($redirect->refresh()->last_used_at)->toBeNull();
});
