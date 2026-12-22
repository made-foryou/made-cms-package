<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Data;

use Made\CmsPackage\Forms\Enums\MailFailure;

/**
 * How a test mail to one address went: the forms that mail there and, when it did not get out, why, with the class
 * and code of the failure. Never its message, which may hold an address or a password. Not tried at all once the mail
 * server turned out to be out of reach.
 */
final readonly class TestMail
{
    /**
     * @param  list<string>  $forms  the names of the open forms that mail to the address, by their key
     */
    public function __construct(
        public string $address,
        public array $forms,
        public ?MailFailure $failure = null,
        public ?string $exception = null,
        public int|string $code = 0,
        public bool $tried = true,
    ) {}
}
