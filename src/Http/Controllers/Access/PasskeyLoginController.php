<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Access;

use Illuminate\Http\JsonResponse;
use Made\CmsPackage\Access\Actions\LogInWithPasskey;
use Made\CmsPackage\Access\Exceptions\PasskeyLoginRejected;
use Made\CmsPackage\Http\Requests\Access\PasskeyLoginRequest;
use Made\CmsPackage\Http\Responses\LoggedInResponse;

final class PasskeyLoginController
{
    public function __invoke(PasskeyLoginRequest $request): JsonResponse
    {
        try {
            $result = LogInWithPasskey::run($request->toData());
        } catch (PasskeyLoginRejected) {
            $request->reject('credential', 'passkey_invalid');
        }

        return LoggedInResponse::make($request, $result, remember: true);
    }
}
