<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Enums\RedirectOrigin;
use Made\CmsPackage\Content\Enums\RedirectType;

it('answers a permanent redirect with a 301 and a temporary one with a 302', function (): void {
    expect(RedirectType::Permanent->status())->toBe(301)
        ->and(RedirectType::Temporary->status())->toBe(302);
});

it('stores the type and the origin of a redirect as string values', function (): void {
    expect(array_map(static fn (RedirectType $type): string => $type->value, RedirectType::cases()))->toBe(['permanent', 'temporary'])
        ->and(array_map(static fn (RedirectOrigin $origin): string => $origin->value, RedirectOrigin::cases()))->toBe(['manual', 'moved', 'deleted', 'imported']);
});
