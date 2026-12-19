<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Made\CmsPackage\Access\Enums\PasskeyFailure;
use Made\CmsPackage\Access\Models\Passkey;
use Made\CmsPackage\Http\Cms\AccountDialog;
use Made\CmsPackage\Http\Session\EditorSession;

/**
 * The answers to the script of the window Passkey toevoegen: making a passkey takes the browser, so these two steps
 * answer JSON. The script follows an address it is handed and shows the template a failure names; it decides nothing.
 */
final class PasskeyResponse
{
    /**
     * The options for the browser to make a passkey with.
     */
    public static function options(string $options): JsonResponse
    {
        return new JsonResponse(['options' => json_decode($options, true, flags: JSON_THROW_ON_ERROR)]);
    }

    /**
     * Added: on to the window of its name, which greets it as new.
     */
    public static function added(Request $request, Passkey $passkey): JsonResponse
    {
        EditorSession::of($request)->holdNewPasskey($passkey->id);

        return new JsonResponse([
            'redirect' => AccountRedirect::window(AccountDialog::PASSKEY_NAME, ['passkey' => (string) $passkey->id]),
        ], 201);
    }

    public static function refused(PasskeyFailure $failure): JsonResponse
    {
        return new JsonResponse(['failure' => $failure->value], 422);
    }

    /**
     * The login got older than confirming lasts: to the window that asks it, which leads back here.
     */
    public static function confirmFirst(string $url): JsonResponse
    {
        return new JsonResponse(['redirect' => $url], 409);
    }
}
