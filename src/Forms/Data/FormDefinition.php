<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Data;

use Made\CmsPackage\Forms\Enums\AfterSending;

/**
 * A form as an editor or the code of a site defines it: its name, its fields in their order and what happens with a
 * submission. CheckFormDefinition says whether it can be taken.
 */
final readonly class FormDefinition
{
    /**
     * @param  list<FieldDefinition>  $fields  the fields in their order; a field of the form left out is removed
     * @param  string|null  $purpose  in one sentence what the form asks the data for; null or empty for none
     * @param  string|null  $mailTo  the address a submission goes to; null or empty for the default address of the site
     * @param  string|null  $thanksMessage  the text a visitor reads after sending; null or empty for the default text
     * @param  int|null  $thanksLinkId  the destination (cms_links) a visitor goes to after sending, when afterSending is a page
     */
    public function __construct(
        public string $name,
        public array $fields = [],
        public ?string $purpose = null,
        public ?string $mailTo = null,
        public bool $confirms = true,
        public AfterSending $afterSending = AfterSending::Message,
        public ?string $thanksMessage = null,
        public ?int $thanksLinkId = null,
    ) {}
}
