<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Data\NewPassword;
use Made\CmsPackage\Access\Data\PasswordCandidate;
use Made\CmsPackage\Access\Events\PasswordChanged;
use Made\CmsPackage\Access\Exceptions\PasswordRejected;
use Made\CmsPackage\Access\Models\Editor;

/**
 * Sets or changes the password of a logged-in editor who confirmed it is them. Every other device is logged out: a
 * session that started before now no longer counts (sessions_valid_from) and every remembered login stops working
 * (remember_token). This device stays logged in, and remembered when it was. Says whether it replaced a password.
 */
final class SetPassword
{
    use AsAction;

    public function handle(NewPassword $new): bool
    {
        $failed = CheckPassword::run(new PasswordCandidate($new->editor, $new->password));

        if ($failed !== []) {
            throw PasswordRejected::for($new->editor->id, $failed);
        }

        [$editor, $replaced] = DB::transaction(function () use ($new): array {
            $editor = Editor::query()->whereKey($new->editor->id)->lockForUpdate()->firstOrFail();
            $replaced = $editor->password !== null && $editor->password !== '';

            $editor->password = $new->password;
            $editor->password_changed_at = now()->toImmutable();
            $editor->sessions_valid_from = now()->toImmutable();
            $editor->setRememberToken(null);
            $editor->save();

            return [$editor, $replaced];
        });

        if ($new->keepRemembered) {
            AuthenticateEditor::run($editor, true);
        }

        PasswordChanged::dispatch($editor, $replaced, $new->userAgent);

        return $replaced;
    }
}
