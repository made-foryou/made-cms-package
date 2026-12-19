<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Access;

use Illuminate\Validation\ValidationException;
use Made\CmsPackage\Http\Requests\LauncherRequest;

/**
 * Asks for the options to log in with a passkey, for the address of step 1.
 */
final class PasskeyLoginOptionsRequest extends LauncherRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * @throws ValidationException when the login in progress expired
     */
    public function ensureLogin(): void
    {
        $this->login()->require();
    }
}
