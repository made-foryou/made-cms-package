<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\EmailChange;

/**
 * The address of an editor changed. It carries the plain token of the link the old address gets to undo the change,
 * so it is handled synchronously and never queued.
 */
final class EditorEmailChanged
{
    use Dispatchable;

    public function __construct(
        public readonly Editor $editor,
        public readonly EmailChange $change,
        public readonly string $undoToken,
        public readonly ?string $userAgent,
    ) {}
}
