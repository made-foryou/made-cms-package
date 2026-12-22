<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Data;

/**
 * Who sent a submission, as far as the visitor said: the name to call them by and the address to answer them at.
 */
final readonly class Sender
{
    /**
     * @param  string|null  $name  one short line, fit for the subject of a mail; null when the visitor gave none
     * @param  string|null  $email  null when the visitor gave none
     */
    public function __construct(
        public ?string $name,
        public ?string $email,
    ) {}
}
