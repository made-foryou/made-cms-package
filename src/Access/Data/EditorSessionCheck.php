<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Data;

use Made\CmsPackage\Access\Models\Editor;

/**
 * Whether the session of a logged-in editor still counts: the moment (a unix timestamp) it started, null when it does
 * not know (a session from before the update, or a login that was just remembered), and whether the editor was just
 * logged in by the remember cookie.
 */
final readonly class EditorSessionCheck
{
    public function __construct(
        public Editor $editor,
        public ?int $startedAt,
        public bool $viaRemember,
    ) {}
}
