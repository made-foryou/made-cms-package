<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Actions;

use Illuminate\Support\Collection;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Forms\Data\Sender;
use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Enums\ShortTextContent;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormField;

/**
 * The one place that says who sent a submission: the name for the subject, the heading and the button of the mail and
 * for the list of submissions, and the address a reply goes to and the confirmation is sent to.
 */
final class DescribeSender
{
    use AsAction;

    /**
     * The longest name, so a name never fills the subject of a mail.
     */
    public const int NAME_MAX_LENGTH = 70;

    /**
     * The name from the field that holds the whole name, or else from the given and the family name; the address from
     * the first e-mail address the visitor filled in. A field removed after the submission came in still counts.
     *
     * @param  array<string, mixed>  $answers  the answers by the key of their field
     */
    public function handle(Form $form, array $answers): Sender
    {
        $fields = FormField::query()->ofForm($form->id)->inOrder()->get();

        return new Sender($this->name($fields, $answers), $this->email($fields, $answers));
    }

    /**
     * @param  Collection<int, FormField>  $fields
     * @param  array<string, mixed>  $answers
     */
    private function name(Collection $fields, array $answers): ?string
    {
        $name = $this->answerOf($fields, $answers, fn (FormField $field): bool => $this->holds($field, ShortTextContent::Name));

        $name ??= trim(implode(' ', array_filter([
            $this->answerOf($fields, $answers, fn (FormField $field): bool => $this->holds($field, ShortTextContent::GivenName)),
            $this->answerOf($fields, $answers, fn (FormField $field): bool => $this->holds($field, ShortTextContent::FamilyName)),
        ])));

        // A typed name may end up in a header of a mail: never a line break, never a control character.
        $line = trim((string) preg_replace('/[\p{C}\s]+/u', ' ', $name));

        return $line === '' ? null : mb_strimwidth($line, 0, self::NAME_MAX_LENGTH, '…');
    }

    /**
     * @param  Collection<int, FormField>  $fields
     * @param  array<string, mixed>  $answers
     */
    private function email(Collection $fields, array $answers): ?string
    {
        $email = $this->answerOf($fields, $answers, fn (FormField $field): bool => $field->kind === FieldKind::Email);

        return $email !== null && filter_var($email, FILTER_VALIDATE_EMAIL) !== false ? $email : null;
    }

    /**
     * The first text answer of a field that matches.
     *
     * @param  Collection<int, FormField>  $fields
     * @param  array<string, mixed>  $answers
     * @param  callable(FormField): bool  $matches
     */
    private function answerOf(Collection $fields, array $answers, callable $matches): ?string
    {
        foreach ($fields as $field) {
            $answer = $answers[$field->key] ?? null;

            if ($matches($field) && is_string($answer) && trim($answer) !== '') {
                return $answer;
            }
        }

        return null;
    }

    private function holds(FormField $field, ShortTextContent $content): bool
    {
        return $field->kind === FieldKind::ShortText && ($field->settings['content'] ?? null) === $content->value;
    }
}
