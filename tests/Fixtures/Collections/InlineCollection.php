<?php

declare(strict_types=1);

namespace Made\CmsPackage\Tests\Fixtures\Collections;

use Made\CmsPackage\Content\Collections\Collection;

/**
 * A collection built in a test, to try one definition without a class per case.
 */
final class InlineCollection extends Collection
{
    /**
     * @param  list<string>|null  $strips
     * @param  list<string>  $defaults
     */
    public function __construct(
        private readonly string $collectionKey,
        private readonly string $overview = 'nieuwsoverzicht',
        private readonly ?array $strips = null,
        private readonly array $defaults = [],
        private readonly ?string $name = null,
    ) {}

    public function key(): string
    {
        return $this->collectionKey;
    }

    public function label(): string
    {
        return $this->name ?? parent::label();
    }

    public function overviewType(): string
    {
        return $this->overview;
    }

    public function strips(): ?array
    {
        return $this->strips;
    }

    public function defaults(): array
    {
        return $this->defaults;
    }
}
