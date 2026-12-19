<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Access;

use Illuminate\Http\JsonResponse;
use Made\CmsPackage\Access\Actions\AddPasskey;
use Made\CmsPackage\Access\Exceptions\PasskeyRejected;
use Made\CmsPackage\Http\Requests\Access\AddPasskeyRequest;
use Made\CmsPackage\Http\Responses\PasskeyResponse;

/**
 * Adds the passkey the browser made, then leads on to the window of its name.
 */
final class AddPasskeyController
{
    public function __invoke(AddPasskeyRequest $request): JsonResponse
    {
        try {
            $passkey = AddPasskey::run($request->toData());
        } catch (PasskeyRejected $exception) {
            return PasskeyResponse::refused($exception->failure);
        }

        return PasskeyResponse::added($request, $passkey);
    }
}
