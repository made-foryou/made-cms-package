<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Session;

use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use JsonException;
use Made\CmsPackage\Access\Data\RecoveryCodes;
use Made\CmsPackage\Access\Data\TwoFactorSetup;
use Made\CmsPackage\Support\Passkeys;

/**
 * The session of a logged-in editor in this browser: when it started, when the editor last confirmed it is them, a
 * random binding that ties a code to confirm with to this browser, the key of two factor shown to scan until it is on
 * and the recovery codes to show once. Transport state only; the rules for them live in the Access actions
 * (CheckEditorSession, CheckConfirmation, ConfirmTwoFactor).
 */
final readonly class EditorSession
{
    private const string STARTED_AT = 'made-cms-package.editor.started_at';

    private const string VERIFIED_AT = 'made-cms-package.editor.verified_at';

    private const string BINDING = 'made-cms-package.editor.binding';

    private const string TWO_FACTOR_SETUP = 'made-cms-package.editor.two_factor_setup';

    private const string RECOVERY_CODES = 'made-cms-package.editor.recovery_codes';

    private const string PASSKEY_REGISTRATION = 'made-cms-package.editor.passkey_registration';

    private const string NEW_PASSKEY = 'made-cms-package.editor.new_passkey';

    public function __construct(
        private Request $request,
        private Session $session,
    ) {}

    public static function of(Request $request): self
    {
        return new self($request, $request->session());
    }

    public function start(): void
    {
        $this->session->put(self::STARTED_AT, now()->getTimestamp());
    }

    public function startedAt(): ?int
    {
        return $this->moment(self::STARTED_AT);
    }

    /**
     * The editor typed something to prove it is them: a password, a code or a link at the login, or a confirmation.
     */
    public function verify(): void
    {
        $this->session->put(self::VERIFIED_AT, now()->getTimestamp());
    }

    public function verifiedAt(): ?int
    {
        return $this->moment(self::VERIFIED_AT);
    }

    public function binding(): string
    {
        $binding = $this->session->get(self::BINDING);

        if (! is_string($binding) || $binding === '') {
            $binding = Str::random(40);
            $this->session->put(self::BINDING, $binding);
        }

        return $binding;
    }

    /**
     * Whether this browser holds the remember cookie of the CMS ("onthoud mij"), which a new password replaces.
     */
    public function remembered(): bool
    {
        $guard = auth()->guard(config()->string('made-cms-package.auth.guard'));

        return $guard instanceof SessionGuard && $this->request->cookies->has($guard->getRecallerName());
    }

    /**
     * The key of two factor this browser shows the editor to scan, until a code from the app turns it on. It is not in
     * the database before that, so nobody can leave a key ready for the editor to scan elsewhere.
     */
    public function pendingTwoFactorSetup(int $editorId): ?TwoFactorSetup
    {
        $held = $this->decrypted(self::TWO_FACTOR_SETUP);

        return ($held['editor'] ?? null) === $editorId && is_string($held['secret'] ?? null) && is_string($held['url'] ?? null)
            ? new TwoFactorSetup($held['secret'], $held['url'])
            : null;
    }

    public function holdTwoFactorSetup(int $editorId, TwoFactorSetup $setup): void
    {
        $this->encrypt(self::TWO_FACTOR_SETUP, ['editor' => $editorId, 'secret' => $setup->secret, 'url' => $setup->otpauthUrl]);
    }

    public function forgetTwoFactorSetup(): void
    {
        $this->session->forget(self::TWO_FACTOR_SETUP);
    }

    /**
     * Shows the new recovery codes on the next page only: after a reload they are gone.
     *
     * @param  bool  $enabled  whether they came with turning two factor on, else they replaced the old ones
     */
    public function showRecoveryCodes(int $editorId, RecoveryCodes $codes, bool $enabled): void
    {
        $this->encrypt(self::RECOVERY_CODES, ['editor' => $editorId, 'codes' => $codes->codes, 'enabled' => $enabled], flash: true);
    }

    /**
     * The recovery codes to show on this page, and whether two factor just went on with them.
     *
     * @return array{codes: list<string>, enabled: bool}|null
     */
    public function recoveryCodes(int $editorId): ?array
    {
        $held = $this->decrypted(self::RECOVERY_CODES);
        $codes = $held['codes'] ?? null;

        if (($held['editor'] ?? null) !== $editorId || ! is_array($codes) || ! array_is_list($codes) || $codes === []) {
            return null;
        }

        return [
            'codes' => array_values(array_filter($codes, is_string(...))),
            'enabled' => ($held['enabled'] ?? false) === true,
        ];
    }

    /**
     * The options this browser was handed to make a passkey of the editor: they count once and for
     * Passkeys::TIMEOUT_SECONDS, so an answer can never be sent twice.
     */
    public function offerPasskeyRegistration(int $editorId, string $options): void
    {
        $this->session->put(self::PASSKEY_REGISTRATION, [
            'editor' => $editorId,
            'options' => $options,
            'expires' => now()->getTimestamp() + Passkeys::TIMEOUT_SECONDS,
        ]);
    }

    public function takePasskeyRegistration(int $editorId): ?string
    {
        $held = $this->session->pull(self::PASSKEY_REGISTRATION);

        return is_array($held)
            && ($held['editor'] ?? null) === $editorId
            && is_string($held['options'] ?? null)
            && is_int($held['expires'] ?? null)
            && $held['expires'] >= now()->getTimestamp()
                ? $held['options']
                : null;
    }

    /**
     * The passkey this browser just added: the window of its name greets it as new until that name is saved.
     */
    public function holdNewPasskey(int $passkeyId): void
    {
        $this->session->put(self::NEW_PASSKEY, $passkeyId);
    }

    public function isNewPasskey(int $passkeyId): bool
    {
        return $this->session->get(self::NEW_PASSKEY) === $passkeyId;
    }

    public function forgetNewPasskey(): void
    {
        $this->session->forget(self::NEW_PASSKEY);
    }

    public function forget(): void
    {
        $this->session->forget([self::STARTED_AT, self::VERIFIED_AT, self::BINDING, self::TWO_FACTOR_SETUP, self::RECOVERY_CODES, self::PASSKEY_REGISTRATION, self::NEW_PASSKEY]);
    }

    /**
     * Secrets stay encrypted in the session, also where it is stored in a file or a database.
     *
     * @param  array<string, mixed>  $value
     */
    private function encrypt(string $key, array $value, bool $flash = false): void
    {
        $encrypted = Crypt::encryptString(json_encode($value, JSON_THROW_ON_ERROR));

        $flash ? $this->session->flash($key, $encrypted) : $this->session->put($key, $encrypted);
    }

    /**
     * @return array<array-key, mixed>
     */
    private function decrypted(string $key): array
    {
        $value = $this->session->get($key);

        if (! is_string($value)) {
            return [];
        }

        try {
            $decoded = json_decode(Crypt::decryptString($value), true, flags: JSON_THROW_ON_ERROR);
        } catch (DecryptException|JsonException) {
            return [];
        }

        return is_array($decoded) ? $decoded : [];
    }

    private function moment(string $key): ?int
    {
        $moment = $this->session->get($key);

        return is_int($moment) ? $moment : null;
    }
}
