<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Exceptions;

use Made\CmsPackage\Forms\Enums\OpenFormRefusal;
use RuntimeException;

/**
 * A form cannot open, or a change would leave an open form unable to open: the refusals say why.
 */
final class FormCannotOpen extends RuntimeException
{
    /**
     * @param  non-empty-list<OpenFormRefusal>  $refusals
     */
    private function __construct(
        public readonly int $formId,
        public readonly array $refusals,
        string $form,
    ) {
        $reasons = implode(', ', array_map(static fn (OpenFormRefusal $refusal): string => $refusal->value, $refusals));
        $needs = implode(' ', array_map(self::need(...), $refusals));

        parent::__construct("The form [{$form}] cannot open: [{$reasons}]. {$needs}");
    }

    /**
     * @param  non-empty-list<OpenFormRefusal>  $refusals
     */
    public static function for(int $formId, array $refusals): self
    {
        return new self($formId, $refusals, (string) $formId);
    }

    /**
     * The same refusal, told to the developer of a site whose code sets up the form, by its key.
     */
    public function forSetup(string $formKey): self
    {
        return new self($this->formId, $this->refusals, $formKey);
    }

    /**
     * What a developer gives the form so it can open.
     */
    private static function need(OpenFormRefusal $refusal): string
    {
        return match ($refusal) {
            OpenFormRefusal::NoFields => 'Give it a field.',
            OpenFormRefusal::NoAddress => 'Give it an address of its own (mailTo), or the site a default address mail can go to (MADE_CMS_FORMS_MAIL_TO).',
            OpenFormRefusal::NoThanksPage => 'Choose the page a visitor goes to after sending (thanksLinkId), or show a message instead.',
        };
    }
}
