<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Enums\RedirectType;

/**
 * Where an editor sends the visitors of a dead door ("Waarheen?" and "Voor hoelang?", design 9.5).
 */
final readonly class ForwardChoice
{
    public function __construct(
        public LinkTarget $to,
        public RedirectType $type = RedirectType::Permanent,
    ) {}
}
