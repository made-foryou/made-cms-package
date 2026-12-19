<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Data;

use Carbon\CarbonImmutable;

/**
 * One passkey of an editor as Je account lists it.
 */
final readonly class PasskeyOverview
{
    /**
     * @param  CarbonImmutable|null  $createdAt  null only for a row written without timestamps
     * @param  CarbonImmutable|null  $lastUsedAt  null while it never logged in
     */
    public function __construct(
        public int $id,
        public string $name,
        public ?CarbonImmutable $createdAt,
        public ?CarbonImmutable $lastUsedAt,
    ) {}
}
