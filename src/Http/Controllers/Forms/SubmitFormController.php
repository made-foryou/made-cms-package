<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Forms;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Forms\Actions\ReceiveSubmission;
use Made\CmsPackage\Forms\Exceptions\AnswersRefused;
use Made\CmsPackage\Forms\Exceptions\FormNotTakingSubmissions;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Http\Requests\Forms\SubmitFormRequest;
use Made\CmsPackage\Http\Responses\FormReplyResponse;

/**
 * Takes what a visitor sends with a form on the site.
 */
final class SubmitFormController
{
    public function __invoke(SubmitFormRequest $request, Form $form): JsonResponse|RedirectResponse
    {
        try {
            ReceiveSubmission::run($request->toData($form));
        } catch (AnswersRefused $refused) {
            return FormReplyResponse::refused($request, $refused);
        } catch (FormNotTakingSubmissions $refused) {
            return FormReplyResponse::notTaken($request, $form, $refused);
        }

        return FormReplyResponse::sent($request, $form);
    }
}
