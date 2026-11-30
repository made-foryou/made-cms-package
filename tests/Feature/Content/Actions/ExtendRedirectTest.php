<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Actions\ExtendRedirect;
use Made\CmsPackage\Content\Actions\MakeRedirectPermanent;
use Made\CmsPackage\Content\Enums\RedirectType;
use Made\CmsPackage\Content\Models\Redirect;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-11-30 10:00:00'));
});

it('extends a temporary redirect by a month from its last day, or from today once it passed', function (?string $until, ?string $extended): void {
    $redirect = Redirect::factory()->temporary($until)->create();

    expect(ExtendRedirect::run($redirect)->refresh()->ends_on?->toDateString())->toBe($extended);
})->with([
    'past its last day' => ['2026-08-31', '2026-12-30'],
    'not yet ended' => ['2027-01-31', '2027-02-28'],
    'without an end' => [null, null],
]);

it('leaves a permanent redirect as it is', function (): void {
    $redirect = Redirect::factory()->create();

    expect(ExtendRedirect::run($redirect)->refresh()->ends_on)->toBeNull();
});

it('makes a temporary redirect permanent, without an end', function (): void {
    $redirect = Redirect::factory()->temporary('2026-08-31')->create();

    $permanent = MakeRedirectPermanent::run($redirect)->refresh();

    expect($permanent->type)->toBe(RedirectType::Permanent)
        ->and($permanent->ends_on)->toBeNull();
});
