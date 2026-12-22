<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Data;

/**
 * A form as the code of a site sets it up once (SetUpForm), in a seeder the deploy runs after migrate: its fixed key,
 * what it holds and whether it opens at once.
 */
final readonly class FormSetup
{
    /**
     * @param  string  $key  what the site finds the form by: lower-case letters and digits in words joined by hyphens
     * @param  bool  $open  whether it takes submissions at once; a form that moves to the CMS must, or the site misses messages
     */
    public function __construct(
        public string $key,
        public FormDefinition $definition,
        public bool $open,
    ) {}
}
