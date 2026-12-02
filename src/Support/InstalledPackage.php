<?php

declare(strict_types=1);

namespace Made\CmsPackage\Support;

use Composer\InstalledVersions;
use OutOfBoundsException;

/**
 * The version of the package Composer installed on this site, as Composer names it: "v0.2.0" from a tag, "dev-main"
 * from a branch (the workbench), null when it cannot tell. Bound once in the provider, so a test puts another in its
 * place.
 */
final readonly class InstalledPackage
{
    public const string NAME = 'made-foryou/made-cms-package';

    private const string RELEASE = '/^\d+\.\d+\.\d+(-[0-9A-Za-z.-]+)?$/';

    public function __construct(
        public ?string $prettyVersion,
    ) {}

    public static function fromComposer(): self
    {
        try {
            return new self(InstalledVersions::getPrettyVersion(self::NAME));
        } catch (OutOfBoundsException) {
            return new self(null);
        }
    }

    /**
     * The released version without its v ("0.2.0", also a pre-release "0.3.0-beta.1"), null for a branch or a version
     * it cannot read.
     */
    public function number(): ?string
    {
        if ($this->prettyVersion === null) {
            return null;
        }

        $version = (string) preg_replace('/^v/i', '', $this->prettyVersion);

        return preg_match(self::RELEASE, $version) === 1 ? $version : null;
    }
}
