<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Data;

use Made\CmsPackage\Support\ReleaseNote;

/**
 * One mail after an update: to whom, the first name it greets, the version the site was updated to and the notes it
 * tells, the newest version the owner did not see with something new or improved (usually that same version).
 */
final readonly class UpdateMail
{
    public function __construct(
        public string $email,
        public ?string $firstName,
        public string $version,
        public ReleaseNote $news,
    ) {}
}
