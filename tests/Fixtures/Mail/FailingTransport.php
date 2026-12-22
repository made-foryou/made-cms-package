<?php

declare(strict_types=1);

namespace Made\CmsPackage\Tests\Fixtures\Mail;

use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Throwable;

/**
 * A mail transport that fails every mail with the given exception, as a mail server that cannot be reached or that
 * refuses the mail.
 */
final class FailingTransport extends AbstractTransport
{
    public function __construct(
        private readonly Throwable $failure,
    ) {
        parent::__construct();
    }

    public function __toString(): string
    {
        return 'failing://';
    }

    protected function doSend(SentMessage $message): void
    {
        throw $this->failure;
    }
}
