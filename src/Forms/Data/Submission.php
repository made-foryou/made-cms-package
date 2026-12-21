<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Data;

use Made\CmsPackage\Forms\Models\Form;

/**
 * What a visitor sends with a form, as it arrived.
 */
final readonly class Submission
{
    /**
     * @param  array<string, mixed>  $sent  the answers by the key of their field, unchecked
     * @param  string|null  $page  the path of the page the form was sent from; anything else is left out
     * @param  string|null  $network  where the visitor sent it from (an IPv4 address or an IPv6 /64), for the limit of confirmations
     */
    public function __construct(
        public Form $form,
        public array $sent,
        public ?string $page,
        public ?string $network,
    ) {}
}
