<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Forms\Data\AnswerRefusal;
use Made\CmsPackage\Forms\Data\FieldDefinition;

/**
 * What a visitor may read under a field when an answer does not fit, so an editor sees it while setting up the field.
 */
final class ListPossibleRefusals
{
    use AsAction;

    /**
     * @param  FieldDefinition  $field  a field as CheckFormDefinition gave it back, or read from the form
     * @return list<AnswerRefusal>
     */
    public function handle(FieldDefinition $field): array
    {
        return $field->kind->rules()->possibleRefusals($field->settings, $field->required);
    }
}
