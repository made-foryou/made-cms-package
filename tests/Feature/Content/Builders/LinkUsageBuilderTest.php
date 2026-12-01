<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\LinkUsage;

it('finds the places of a destination', function (): void {
    [$bond, $about] = Link::factory()->count(2)->create()->all();
    $first = LinkUsage::factory()->create(['link_id' => $bond->id]);
    LinkUsage::factory()->create(['link_id' => $about->id]);

    expect(LinkUsage::query()->ofLink($bond)->get()->modelKeys())->toBe([$first->id]);
});

it('finds the places of several destinations', function (): void {
    [$bond, $about, $other] = Link::factory()->count(3)->create()->all();
    $first = LinkUsage::factory()->create(['link_id' => $bond->id]);
    $second = LinkUsage::factory()->create(['link_id' => $about->id]);
    LinkUsage::factory()->create(['link_id' => $other->id]);

    expect(LinkUsage::query()->ofLink($bond, $about)->orderBy('id')->get()->modelKeys())->toBe([$first->id, $second->id]);
});
