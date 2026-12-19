<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Access;

use Illuminate\Http\JsonResponse;
use Made\CmsPackage\Access\Actions\StartPasskeyLogin;
use Made\CmsPackage\Http\Requests\Access\PasskeyLoginOptionsRequest;
use Made\CmsPackage\Http\Responses\StepResponse;
use Made\CmsPackage\Http\Session\LoginSession;

final class PasskeyLoginOptionsController
{
    public function __invoke(PasskeyLoginOptionsRequest $request): JsonResponse
    {
        $request->ensureLogin();

        $options = StartPasskeyLogin::run();
        LoginSession::of($request)->offerPasskey($options);

        return StepResponse::passkey($request, $options);
    }
}
