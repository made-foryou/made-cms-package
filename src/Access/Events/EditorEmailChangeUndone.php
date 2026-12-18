<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\EmailChange;

/**
 * The old address undid a change of the address: it is the address of the editor again, without a password or two
 * factor and logged out everywhere.
 */
final class EditorEmailChangeUndone
{
    use Dispatchable;

    public function __construct(
        public readonly Editor $editor,
        public readonly EmailChange $change,
        public readonly ?string $userAgent,
    ) {}
}
