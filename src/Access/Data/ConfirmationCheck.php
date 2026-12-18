<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Data;

/**
 * Whether an editor may do something sensitive without confirming again: the moment (a unix timestamp) this browser
 * last logged in with something typed or confirmed, null when it never did (a login that was remembered).
 */
final readonly class ConfirmationCheck
{
    public function __construct(
        public ?int $verifiedAt,
    ) {}
}
