<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Forms;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Forms\Actions\ResendHeldSubmissions;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Http\Requests\Forms\ResendFormMailRequest;
use Made\CmsPackage\Http\Responses\FormsRedirect;

/**
 * Mails the submissions of a form that wait, now.
 */
final class ResendFormMailController
{
    public function __invoke(ResendFormMailRequest $request, Form $form): RedirectResponse
    {
        return FormsRedirect::resent($form->id, ResendHeldSubmissions::run($form->id));
    }
}
