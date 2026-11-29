<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * A Disallow rule of robots.txt an editor sets in the CMS: the robot ("*" for every robot), the pattern of the paths
 * with * and $ as Google reads them, why it is there, and who sets it.
 */
final readonly class NewRobotsRule
{
    public function __construct(
        public string $userAgent,
        public string $path,
        public ?string $note = null,
        public ?int $editorId = null,
    ) {}
}
