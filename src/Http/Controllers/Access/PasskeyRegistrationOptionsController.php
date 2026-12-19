<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Access;

use Illuminate\Http\JsonResponse;
use Made\CmsPackage\Access\Actions\StartPasskeyRegistration;
use Made\CmsPackage\Access\Exceptions\PasskeyRejected;
use Made\CmsPackage\Http\Requests\Access\PasskeyRegistrationOptionsRequest;
use Made\CmsPackage\Http\Responses\PasskeyResponse;
use Made\CmsPackage\Http\Session\EditorSession;

/**
 * The options for the browser to make a passkey of the editor, kept in this session for the answer.
 */
final class PasskeyRegistrationOptionsController
{
    public function __invoke(PasskeyRegistrationOptionsRequest $request): JsonResponse
    {
        $start = $request->toData();

        try {
            $options = StartPasskeyRegistration::run($start);
        } catch (PasskeyRejected $exception) {
            return PasskeyResponse::refused($exception->failure);
        }

        EditorSession::of($request)->offerPasskeyRegistration($start->editor->id, $options);

        return PasskeyResponse::options($options);
    }
}
