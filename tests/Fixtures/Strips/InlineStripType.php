<?php

declare(strict_types=1);

namespace Made\CmsPackage\Tests\Fixtures\Strips;

use Made\CmsPackage\Content\Strips\Fields\Field;
use Made\CmsPackage\Content\Strips\StripType;

/**
 * A strip type built in a test, to try one definition without a class per case.
 */
final class InlineStripType extends StripType
{
    /**
     * @param  list<Field>  $fields
     * @param  string|null  $stripLabel  the name in the catalogue, else the one from the class name
     * @param  string|null  $stripCategory  the group in the catalogue, else none
     * @param  string|null  $stripPreview  the path of its picture in the public folder, else none
     */
    public function __construct(
        private readonly string $stripKey,
        private readonly array $fields,
        private readonly ?string $stripLabel = null,
        private readonly ?string $stripCategory = null,
        private readonly ?string $stripPreview = null,
    ) {}

    public function key(): string
    {
        return $this->stripKey;
    }

    public function label(): string
    {
        return $this->stripLabel ?? parent::label();
    }

    public function category(): ?string
    {
        return $this->stripCategory;
    }

    public function preview(): ?string
    {
        return $this->stripPreview;
    }

    public function fields(): array
    {
        return $this->fields;
    }
}
