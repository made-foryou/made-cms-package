<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Access;

use Made\CmsPackage\Access\Data\PasskeyLogin;
use Made\CmsPackage\Http\Requests\LauncherRequest;

/**
 * The passkey the browser gave for the address of step 1, as PublicKeyCredential.toJSON() in a string, with the options
 * this browser got for it (taken once).
 */
final class PasskeyLoginRequest extends LauncherRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'credential' => ['required', 'string', 'max:16384'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'credential.*' => $this->error('passkey_invalid'),
        ];
    }

    public function toData(): PasskeyLogin
    {
        [$email] = $this->login()->require();

        return new PasskeyLogin(
            email: $email,
            options: $this->login()->takePasskeyOptions() ?? '',
            answer: $this->string('credential')->toString(),
        );
    }
}
