<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Forms;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Content\Actions\ResolveLink;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Forms\Actions\CreateForm;
use Made\CmsPackage\Forms\Exceptions\InvalidFormDefinition;
use Made\CmsPackage\Http\Requests\Forms\StoreFormRequest;
use Made\CmsPackage\Http\Responses\FormsRedirect;

/**
 * Makes the form of the steps, a draft, and shows Klaar. A refusal goes back to the steps with its field.
 */
final class StoreFormController
{
    public function __invoke(StoreFormRequest $request): RedirectResponse
    {
        $page = $request->thanksPage();
        $link = $page === null ? null : ResolveLink::run(LinkTarget::page($page));

        try {
            $form = CreateForm::run($request->toData($link?->id), $request->editorId());
        } catch (InvalidFormDefinition $refused) {
            $request->rejectDefinition($refused);
        }

        return FormsRedirect::created($form);
    }
}
