<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Session;

use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * The session of a logged-in editor in this browser: when it started, when the editor last confirmed it is them, and a
 * random binding that ties a code to confirm with to this browser. Transport state only; the rules for them live in
 * the Access actions (CheckEditorSession, CheckConfirmation).
 */
final readonly class EditorSession
{
    private const string STARTED_AT = 'made-cms-package.editor.started_at';

    private const string VERIFIED_AT = 'made-cms-package.editor.verified_at';

    private const string BINDING = 'made-cms-package.editor.binding';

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

    public function forget(): void
    {
        $this->session->forget([self::STARTED_AT, self::VERIFIED_AT, self::BINDING]);
    }

    private function moment(string $key): ?int
    {
        $moment = $this->session->get($key);

        return is_int($moment) ? $moment : null;
    }
}
