<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Forms\Data\FieldDefinition;

/**
 * The attributes a browser needs to mirror a field, so a site in Blade, Vue or React sets them on the input of the
 * field as they are and decides nothing itself.
 */
final class DescribeFieldInput
{
    use AsAction;

    /**
     * Days count from today, in the time zone of the application.
     *
     * @return array<string, string|int|true>
     */
    public function handle(FieldDefinition $field): array
    {
        return $field->kind->rules()->inputAttributes($field->settings, $field->required, now()->toImmutable()->startOfDay());
    }
}
