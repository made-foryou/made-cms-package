<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Forms;

use Made\CmsPackage\Forms\Actions\CheckFormDefinition;
use Made\CmsPackage\Forms\Actions\FindDefaultRecipient;
use Made\CmsPackage\Forms\Data\FormDefinition;
use Made\CmsPackage\Forms\Enums\AfterSending;
use Made\CmsPackage\Forms\Exceptions\InvalidFormDefinition;
use Made\CmsPackage\Http\Cms\FormSettings;
use Made\CmsPackage\Http\Cms\FormStarts;
use Made\CmsPackage\Http\Requests\LauncherRequest;

/**
 * The steps of a new form: its name, what it begins with, what it asks the data for, and what happens with a
 * submission. It refuses what Forms would refuse (CheckFormDefinition), so the editor reads every message at once and
 * the destination of the thank-you page is made for no form that is refused. Only the length of the thank-you text is
 * left to Forms: a browser sends a line break as two characters, and that text goes with no page.
 */
final class StoreFormRequest extends LauncherRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:'.CheckFormDefinition::NAME_MAX_LENGTH],
            FormStarts::FIELD => FormStarts::rules(),
            'purpose' => ['nullable', 'string', 'max:'.CheckFormDefinition::PURPOSE_MAX_LENGTH],
            ...FormSettings::rules(needsAddress: FindDefaultRecipient::run() === null),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.max' => $this->error('name_too_long'),
            'name.*' => $this->error('name_missing'),
            FormStarts::FIELD.'.*' => $this->error('start_missing'),
            'purpose.*' => $this->error('purpose_too_long'),
            FormSettings::MAIL_TO.'.required' => $this->error('address_missing'),
            FormSettings::MAIL_TO.'.*' => $this->error('address_invalid'),
            FormSettings::AFTER_SENDING.'.*' => $this->error('after_sending_missing'),
            FormSettings::THANKS_MESSAGE.'.*' => $this->error('thanks_too_long'),
            // Not for every rule: a page that is gone has a message of its own (FormSettings).
            FormSettings::THANKS_PAGE.'.required' => $this->error('thanks_page_missing'),
            FormSettings::THANKS_PAGE.'.integer' => $this->error('thanks_page_missing'),
            FormSettings::THANKS_PAGE.'.min' => $this->error('thanks_page_missing'),
        ];
    }

    /**
     * The page a visitor goes to after sending; null when the form thanks with a text.
     */
    public function thanksPage(): ?int
    {
        return $this->afterSending() === AfterSending::Page ? $this->integer(FormSettings::THANKS_PAGE) : null;
    }

    /**
     * What the editor filled in for the part they did not choose, the text or the page, is left out.
     *
     * @param  int|null  $thanksLinkId  the destination of thanksPage()
     */
    public function toData(?int $thanksLinkId): FormDefinition
    {
        $afterSending = $this->afterSending();

        return new FormDefinition(
            name: $this->string('name')->toString(),
            fields: FormStarts::fields($this->string(FormStarts::FIELD)->toString()),
            purpose: $this->string('purpose')->toString(),
            mailTo: $this->string(FormSettings::MAIL_TO)->toString(),
            confirms: $this->boolean(FormSettings::CONFIRMS),
            afterSending: $afterSending,
            thanksMessage: $afterSending === AfterSending::Message ? $this->string(FormSettings::THANKS_MESSAGE)->toString() : null,
            thanksLinkId: $thanksLinkId,
        );
    }

    /**
     * Refuses the form with the message of CheckFormDefinition under its field. The fields of a start always pass it,
     * so a refusal about one is a mistake in the CMS and no message for the editor.
     */
    public function rejectDefinition(InvalidFormDefinition $refused): never
    {
        $field = match ($refused->path) {
            'name', 'purpose' => $refused->path,
            'mailTo' => FormSettings::MAIL_TO,
            'thanksMessage' => FormSettings::THANKS_MESSAGE,
            default => throw $refused,
        };

        $this->reject($field, $refused->error->value);
    }

    protected function error(string $key): string
    {
        $limits = [
            'name_too_long' => CheckFormDefinition::NAME_MAX_LENGTH,
            'purpose_too_long' => CheckFormDefinition::PURPOSE_MAX_LENGTH,
            'thanks_too_long' => CheckFormDefinition::THANKS_MAX_LENGTH,
        ];

        return (string) __('made-cms-package::forms.errors.'.$key, ['max' => $limits[$key] ?? '']);
    }

    private function afterSending(): AfterSending
    {
        return $this->enum(FormSettings::AFTER_SENDING, AfterSending::class) ?? AfterSending::Message;
    }
}
