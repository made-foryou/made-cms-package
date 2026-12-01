<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Enums\LinkCheckStatus;
use Made\CmsPackage\Content\Enums\LinkProblem;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\LinkUsage;
use Made\CmsPackage\Content\Models\Redirect;

it('reads what the check of a destination found in its own types', function (): void {
    $link = Link::factory()->checked(LinkCheckStatus::Broken, LinkProblem::NotFound, status: 404, failures: 2)->create([
        'response_ms' => 412,
        'checked_at' => '2026-12-02 03:10:04',
    ]);

    $stored = Link::query()->findOrFail($link->id);

    expect($stored->check_status)->toBe(LinkCheckStatus::Broken)
        ->and($stored->check_reason)->toBe(LinkProblem::NotFound)
        ->and($stored->http_status)->toBe(404)
        ->and($stored->response_ms)->toBe(412)
        ->and($stored->check_failures)->toBe(2)
        ->and($stored->checked_at?->toDateTimeString())->toBe('2026-12-02 03:10:04');
});

it('is never checked until it is', function (): void {
    $stored = Link::query()->findOrFail(Link::factory()->create()->id);

    expect($stored->check_status)->toBeNull()
        ->and($stored->check_reason)->toBeNull()
        ->and($stored->http_status)->toBeNull()
        ->and($stored->check_failures)->toBe(0)
        ->and($stored->checked_at)->toBeNull();
});

it('knows its places and the redirects that send their visitors there', function (): void {
    $link = Link::factory()->create();
    $usage = LinkUsage::factory()->create(['link_id' => $link->id]);
    $redirect = Redirect::factory()->create(['link_id' => $link->id]);
    LinkUsage::factory()->create();

    expect($link->usages->modelKeys())->toBe([$usage->id])
        ->and($link->redirects->modelKeys())->toBe([$redirect->id]);
});
