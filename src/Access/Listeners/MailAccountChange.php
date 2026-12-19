<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Listeners;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;
use Made\CmsPackage\Access\Actions\DescribeEditor;
use Made\CmsPackage\Access\Enums\AccountChange;
use Made\CmsPackage\Access\Events\EditorEmailChangeUndone;
use Made\CmsPackage\Access\Events\PasskeyAdded;
use Made\CmsPackage\Access\Events\PasskeyRemoved;
use Made\CmsPackage\Access\Events\PasswordChanged;
use Made\CmsPackage\Access\Events\PasswordRemoved;
use Made\CmsPackage\Access\Events\RecoveryCodesRegenerated;
use Made\CmsPackage\Access\Events\RecoveryCodeUsed;
use Made\CmsPackage\Access\Events\TwoFactorDisabled;
use Made\CmsPackage\Access\Events\TwoFactorEnabled;
use Made\CmsPackage\Access\Notifications\AccountChangedNotification;
use Made\CmsPackage\Support\Locale;
use Made\CmsPackage\Support\Site;

/**
 * Tells the editor by mail, once the answer is sent, that how they log in changed: the password set, changed or
 * removed (with two factor, when that went off too), two factor on or off, new recovery codes, a recovery code used,
 * a passkey added or removed, or a change of the address undone (to the address that is back).
 */
final class MailAccountChange
{
    public function handle(PasswordChanged|PasswordRemoved|TwoFactorEnabled|TwoFactorDisabled|RecoveryCodesRegenerated|RecoveryCodeUsed|EditorEmailChangeUndone|PasskeyAdded|PasskeyRemoved $event): void
    {
        $editor = $event->editor;

        $notification = new AccountChangedNotification(
            change: $this->change($event),
            site: Site::name(),
            url: Site::url(route('made-cms-package.account', [], false)),
            changedAt: $this->changedAt($event),
            firstName: DescribeEditor::run($editor)->firstName,
            userAgent: $event->userAgent,
            count: $this->count($event),
            passkey: $event instanceof PasskeyAdded || $event instanceof PasskeyRemoved ? $event->name : null,
        );
        $notification->locale(Locale::launcher());

        $email = $editor->email;

        defer(static fn () => Notification::route('mail', $email)->notifyNow($notification), always: true);
    }

    private function change(PasswordChanged|PasswordRemoved|TwoFactorEnabled|TwoFactorDisabled|RecoveryCodesRegenerated|RecoveryCodeUsed|EditorEmailChangeUndone|PasskeyAdded|PasskeyRemoved $event): AccountChange
    {
        return match (true) {
            $event instanceof PasswordChanged => $event->replaced ? AccountChange::PasswordChanged : AccountChange::PasswordSet,
            $event instanceof PasswordRemoved => $event->twoFactorOff ? AccountChange::PasswordAndTwoFactorRemoved : AccountChange::PasswordRemoved,
            $event instanceof TwoFactorEnabled => AccountChange::TwoFactorEnabled,
            $event instanceof TwoFactorDisabled => AccountChange::TwoFactorDisabled,
            $event instanceof RecoveryCodesRegenerated => AccountChange::RecoveryCodesRegenerated,
            $event instanceof RecoveryCodeUsed => AccountChange::RecoveryCodeUsed,
            $event instanceof EditorEmailChangeUndone => AccountChange::EmailChangeUndone,
            $event instanceof PasskeyAdded => AccountChange::PasskeyAdded,
            $event instanceof PasskeyRemoved => AccountChange::PasskeyRemoved,
        };
    }

    private function changedAt(PasswordChanged|PasswordRemoved|TwoFactorEnabled|TwoFactorDisabled|RecoveryCodesRegenerated|RecoveryCodeUsed|EditorEmailChangeUndone|PasskeyAdded|PasskeyRemoved $event): CarbonImmutable
    {
        return match (true) {
            $event instanceof PasswordChanged => ($event->editor->password_changed_at ?? now())->toImmutable(),
            $event instanceof TwoFactorEnabled => ($event->editor->two_factor_confirmed_at ?? now())->toImmutable(),
            default => now()->toImmutable(),
        };
    }

    /**
     * What the mail counts: the recovery codes handed out or left after one was used, or the passkeys left after one
     * was removed.
     */
    private function count(PasswordChanged|PasswordRemoved|TwoFactorEnabled|TwoFactorDisabled|RecoveryCodesRegenerated|RecoveryCodeUsed|EditorEmailChangeUndone|PasskeyAdded|PasskeyRemoved $event): int
    {
        return match (true) {
            $event instanceof TwoFactorEnabled => count($event->editor->two_factor_recovery_codes ?? []),
            $event instanceof RecoveryCodesRegenerated => $event->count,
            $event instanceof RecoveryCodeUsed, $event instanceof PasskeyRemoved => $event->left,
            default => 0,
        };
    }
}
