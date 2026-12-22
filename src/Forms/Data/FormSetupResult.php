<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Data;

use Made\CmsPackage\Forms\Enums\FormSetupOutcome;
use Made\CmsPackage\Forms\Models\Form;

/**
 * What setting up a form did (SetUpForm).
 */
final readonly class FormSetupResult
{
    /**
     * @param  Form|null  $form  the form with the key; null when an editor removed it
     */
    public function __construct(
        public FormSetupOutcome $outcome,
        public ?Form $form,
    ) {}
}
