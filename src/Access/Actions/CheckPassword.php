<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Data\PasswordCandidate;
use Made\CmsPackage\Access\Enums\PasswordRequirement;

/**
 * The one rule for a new password: long and unique is what counts. At least twelve characters, at most what the hash
 * reads (72 bytes), not the name or e-mail address of the editor and not in a known breach. Only the first five
 * characters of the SHA-1 hash leave the server for that check (Have I Been Pwned), and passwords.uncompromised turns
 * it off.
 */
final class CheckPassword
{
    use AsAction;

    public const int MINIMUM_LENGTH = 12;

    /**
     * Bcrypt reads no further than this: a longer password would match every password that starts the same.
     */
    public const int MAXIMUM_BYTES = 72;

    public function __construct(
        private readonly UncompromisedVerifier $verifier,
    ) {}

    /**
     * The requirements the password does not meet, in the order of requirements().
     *
     * @return list<PasswordRequirement>
     */
    public function handle(PasswordCandidate $candidate): array
    {
        return array_values(array_filter(
            $this->requirements(),
            fn (PasswordRequirement $requirement): bool => ! $this->meets($requirement, $candidate),
        ));
    }

    /**
     * Every requirement a new password has to meet.
     *
     * @return list<PasswordRequirement>
     */
    public function requirements(): array
    {
        $requirements = [PasswordRequirement::MinimumLength, PasswordRequirement::MaximumLength, PasswordRequirement::NotNameOrEmail];

        if (config()->boolean('made-cms-package.passwords.uncompromised')) {
            $requirements[] = PasswordRequirement::NotBreached;
        }

        return $requirements;
    }

    private function meets(PasswordRequirement $requirement, PasswordCandidate $candidate): bool
    {
        $password = $candidate->password;

        return match ($requirement) {
            PasswordRequirement::MinimumLength => mb_strlen($password) >= self::MINIMUM_LENGTH,
            PasswordRequirement::MaximumLength => strlen($password) <= self::MAXIMUM_BYTES,
            PasswordRequirement::NotNameOrEmail => ! in_array($this->plain($password), [
                $this->plain($candidate->editor->name),
                $this->plain($candidate->editor->email),
                $this->plain(strstr($candidate->editor->email, '@', true) ?: ''),
            ], true),
            // A check that does not answer counts as passed: the editor is never locked out of a password by it.
            PasswordRequirement::NotBreached => $this->verifier->verify(['value' => $password, 'threshold' => 0]),
        };
    }

    /**
     * Without capitals and spaces, so "Sanne de Vries" and "SANNEDEVRIES" count as the name.
     */
    private function plain(string $value): string
    {
        return (string) preg_replace('/\s+/u', '', mb_strtolower($value));
    }
}
