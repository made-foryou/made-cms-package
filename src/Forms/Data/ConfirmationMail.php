<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Data;

use Carbon\CarbonImmutable;

/**
 * What the confirmation to a visitor says: a text of the site, with nothing the visitor typed in it, so nobody can
 * send a text of their own through the form to an address of someone else.
 */
final readonly class ConfirmationMail
{
    /**
     * @param  string|null  $purpose  what the form is for, as the editor wrote it
     * @param  string|null  $pageUrl  the absolute address of the page the form was sent from
     * @param  string|null  $replyTo  where a reply goes: whoever the form mails to
     */
    public function __construct(
        public string $formName,
        public ?string $purpose,
        public ?string $pageUrl,
        public CarbonImmutable $sentAt,
        public ?string $replyTo,
    ) {}
}
