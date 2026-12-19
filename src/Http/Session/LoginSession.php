<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Session;

use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Made\CmsPackage\Support\Passkeys;

/**
 * The login in progress in this browser: the typed address and a random binding that ties codes
 * and mail links to this browser. Transport state only; every rule lives in the Access actions.
 */
final readonly class LoginSession
{
    private const string KEY = 'made-cms-package.login';

    private const string TWO_FACTOR = 'made-cms-package.two_factor';

    private const string PASSKEY = 'made-cms-package.passkey_login';

    /**
     * How long the second factor may be entered after the password.
     */
    private const int TWO_FACTOR_SECONDS = 600;

    public function __construct(
        private Session $session,
    ) {}

    public static function of(Request $request): self
    {
        return new self($request->session());
    }

    public function start(string $email): void
    {
        $this->session->put(self::KEY, [
            'email' => mb_strtolower(trim($email)),
            'binding' => Str::random(40),
        ]);
        $this->session->forget(self::PASSKEY);
    }

    public function email(): ?string
    {
        $email = $this->session->get(self::KEY.'.email');

        return is_string($email) ? $email : null;
    }

    public function binding(): ?string
    {
        $binding = $this->session->get(self::KEY.'.binding');

        return is_string($binding) ? $binding : null;
    }

    /**
     * The address and binding of the login in progress, or a message that the editor has to start again.
     *
     * @return array{string, string}
     *
     * @throws ValidationException
     */
    public function require(): array
    {
        $email = $this->email();
        $binding = $this->binding();

        if ($email === null || $binding === null) {
            throw ValidationException::withMessages([
                'email' => __('made-cms-package::launcher.errors.expired'),
            ]);
        }

        return [$email, $binding];
    }

    public function forget(): void
    {
        $this->session->forget([self::KEY, self::TWO_FACTOR, self::PASSKEY]);
    }

    /**
     * The options this browser got for logging in with a passkey, for as long as the browser asks for one.
     */
    public function offerPasskey(string $options): void
    {
        $this->session->put(self::PASSKEY, [
            'options' => $options,
            'expires' => now()->getTimestamp() + Passkeys::TIMEOUT_SECONDS,
        ]);
    }

    /**
     * The options of the passkey login in progress, once: a second answer to them finds none. Null when they expired.
     */
    public function takePasskeyOptions(): ?string
    {
        $offer = $this->session->pull(self::PASSKEY);

        if (! is_array($offer) || ! is_string($offer['options'] ?? null) || ! is_int($offer['expires'] ?? null)
            || $offer['expires'] < now()->getTimestamp()) {
            return null;
        }

        return $offer['options'];
    }

    /**
     * The password was right, the second factor is still to come. The editor stays a guest until then.
     */
    public function awaitTwoFactor(int $editorId, bool $remember): void
    {
        $this->session->put(self::TWO_FACTOR, [
            'editor' => $editorId,
            'remember' => $remember,
            'expires' => now()->getTimestamp() + self::TWO_FACTOR_SECONDS,
        ]);
    }

    /**
     * @return array{editor: int, remember: bool}|null
     */
    public function pendingTwoFactor(): ?array
    {
        $pending = $this->session->get(self::TWO_FACTOR);

        if (! is_array($pending) || ! is_int($pending['editor'] ?? null) || ! is_int($pending['expires'] ?? null)
            || $pending['expires'] < now()->getTimestamp()) {
            return null;
        }

        return ['editor' => $pending['editor'], 'remember' => ($pending['remember'] ?? false) === true];
    }
}
