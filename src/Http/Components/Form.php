<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Made\CmsPackage\Http\Site\VisitorForm;

/**
 * <x-made-cms::form key="contact" />: a form of the CMS a visitor fills in and sends, as plain HTML without a
 * stylesheet, which works without a script. The same form a second time in a page gets a place of its own
 * (place="voettekst"). Nothing for a key no form has, and for a draft outside the edit mode.
 */
final class Form extends Component
{
    public readonly ?VisitorForm $form;

    /**
     * @param  string  $key  the key of the form
     * @param  string|null  $place  which of the places of this form in the page: letters, digits and hyphens
     */
    public function __construct(string $key, ?string $place = null)
    {
        $this->form = VisitorForm::find($key, $place);
    }

    public function shouldRender(): bool
    {
        return $this->form !== null;
    }

    public function render(): View
    {
        return view('made-cms-package::components.form');
    }
}
