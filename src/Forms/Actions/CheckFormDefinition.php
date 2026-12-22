<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Forms\Data\FieldDefinition;
use Made\CmsPackage\Forms\Data\FormDefinition;
use Made\CmsPackage\Forms\Data\FormKey;
use Made\CmsPackage\Forms\Enums\FormDefinitionError;
use Made\CmsPackage\Forms\Exceptions\InvalidFormDefinition;

/**
 * The one rule for what a definition of a form may hold. A screen mirrors the limits, never decides them.
 */
final class CheckFormDefinition
{
    use AsAction;

    public const int NAME_MAX_LENGTH = 100;

    public const int PURPOSE_MAX_LENGTH = 255;

    /**
     * The longest address a mail can go to.
     */
    public const int ADDRESS_MAX_LENGTH = 254;

    public const int THANKS_MAX_LENGTH = 1000;

    public const int LABEL_MAX_LENGTH = 255;

    public const int HELP_MAX_LENGTH = 500;

    /**
     * Returns the definition tidied: every text without the spaces around it, and an empty text as none.
     *
     * @throws InvalidFormDefinition at the first part it cannot take
     */
    public function handle(FormDefinition $definition): FormDefinition
    {
        $name = trim($definition->name);
        $this->refuseWhen($name === '', 'name', FormDefinitionError::NameMissing);
        $this->refuseWhen(mb_strlen($name) > self::NAME_MAX_LENGTH, 'name', FormDefinitionError::NameTooLong);

        $purpose = $this->textOrNull($definition->purpose);
        $this->refuseWhen(mb_strlen($purpose ?? '') > self::PURPOSE_MAX_LENGTH, 'purpose', FormDefinitionError::PurposeTooLong);

        $mailTo = $this->textOrNull($definition->mailTo);
        $this->refuseWhen($mailTo !== null && ! $this->isAddress($mailTo), 'mailTo', FormDefinitionError::AddressInvalid);

        $thanksMessage = $this->textOrNull($definition->thanksMessage);
        $this->refuseWhen(mb_strlen($thanksMessage ?? '') > self::THANKS_MAX_LENGTH, 'thanksMessage', FormDefinitionError::ThanksTooLong);

        return new FormDefinition(
            name: $name,
            fields: $this->checkedFields($definition->fields),
            purpose: $purpose,
            mailTo: $mailTo,
            confirms: $definition->confirms,
            afterSending: $definition->afterSending,
            thanksMessage: $thanksMessage,
            thanksLinkId: $definition->thanksLinkId,
        );
    }

    /**
     * @param  list<FieldDefinition>  $fields
     * @return list<FieldDefinition>
     */
    private function checkedFields(array $fields): array
    {
        $keys = [];
        $checked = [];

        foreach ($fields as $index => $field) {
            $label = trim($field->label);
            $this->refuseWhen($label === '', "fields.{$index}.label", FormDefinitionError::LabelMissing);
            $this->refuseWhen(mb_strlen($label) > self::LABEL_MAX_LENGTH, "fields.{$index}.label", FormDefinitionError::LabelTooLong);

            $help = $this->textOrNull($field->help);
            $this->refuseWhen(mb_strlen($help ?? '') > self::HELP_MAX_LENGTH, "fields.{$index}.help", FormDefinitionError::HelpTooLong);

            $key = $this->textOrNull($field->key);

            if ($key !== null) {
                $this->refuseWhen(! FormKey::isValid($key), "fields.{$index}.key", FormDefinitionError::KeyInvalid);
                $this->refuseWhen(isset($keys[$key]), "fields.{$index}.key", FormDefinitionError::KeyRepeated);
                $keys[$key] = true;
            }

            $settings = $field->kind->rules()->tidy($field->settings, "fields.{$index}.settings");

            $checked[] = new FieldDefinition($field->kind, $label, $key, $help, $field->required, $settings);
        }

        return $checked;
    }

    private function isAddress(string $address): bool
    {
        return mb_strlen($address) <= self::ADDRESS_MAX_LENGTH && filter_var($address, FILTER_VALIDATE_EMAIL) !== false;
    }

    private function textOrNull(?string $text): ?string
    {
        $text = trim($text ?? '');

        return $text === '' ? null : $text;
    }

    private function refuseWhen(bool $refused, string $path, FormDefinitionError $error): void
    {
        if ($refused) {
            throw InvalidFormDefinition::at($path, $error);
        }
    }
}
