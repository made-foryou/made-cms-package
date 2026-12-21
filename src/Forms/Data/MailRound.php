<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Data;

/**
 * How a round of mailing the submissions that wait went.
 */
final readonly class MailRound
{
    /**
     * @param  bool  $stopped  whether the round stopped early because the mail server could not be reached
     */
    public function __construct(
        public int $mailed,
        public int $failed,
        public bool $stopped,
    ) {}
}
