<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Data;

/**
 * How sending what waits for one form went.
 */
final readonly class ResendResult
{
    /**
     * @param  bool  $busy  whether nothing was tried because another round is mailing what waits
     */
    public function __construct(
        public int $mailed,
        public int $failed,
        public bool $busy,
    ) {}
}
