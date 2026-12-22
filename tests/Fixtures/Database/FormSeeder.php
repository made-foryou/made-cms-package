<?php

declare(strict_types=1);

namespace Made\CmsPackage\Tests\Fixtures\Database;

use Illuminate\Database\Seeder;
use Made\CmsPackage\Forms\Actions\SetUpForm;
use Made\CmsPackage\Forms\Data\FieldDefinition;
use Made\CmsPackage\Forms\Data\FormDefinition;
use Made\CmsPackage\Forms\Data\FormSetup;
use Made\CmsPackage\Forms\Enums\FieldKind;

/**
 * The forms of a site as its deploy sets them up, right after migrate.
 */
final class FormSeeder extends Seeder
{
    public function run(): void
    {
        SetUpForm::run(new FormSetup(
            key: 'contact',
            definition: new FormDefinition('Contact', fields: [
                new FieldDefinition(FieldKind::Email, 'E-mailadres', key: 'e-mailadres', required: true),
                new FieldDefinition(FieldKind::LongText, 'Je vraag', key: 'vraag', required: true),
            ]),
            open: true,
        ));
    }
}
