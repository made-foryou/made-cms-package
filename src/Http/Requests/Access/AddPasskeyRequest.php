<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Access;

use Made\CmsPackage\Access\Data\PasskeyRegistration;
use Made\CmsPackage\Http\Launcher\Visitor;
use Made\CmsPackage\Http\Requests\LauncherRequest;
use Made\CmsPackage\Http\Session\EditorSession;
use Made\CmsPackage\Support\Device;

/**
 * The passkey the browser made, sent by the script of the window Passkey toevoegen. It gets a name after the browser
 * and the device ("Safari op Mac"), which the editor changes in the next window. The options it answers count once.
 */
final class AddPasskeyRequest extends LauncherRequest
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

    public function toData(): PasskeyRegistration
    {
        $editor = Visitor::requireEditor($this);

        return new PasskeyRegistration(
            editor: $editor,
            options: EditorSession::of($this)->takePasskeyRegistration($editor->id) ?? '',
            answer: $this->string('credential')->toString(),
            name: $this->suggestedName(),
            userAgent: $this->userAgent(),
        );
    }

    private function suggestedName(): string
    {
        ['device' => $device, 'browser' => $browser] = Device::from($this->userAgent());
        $text = fn (string $key, array $replace = []): string => (string) __('made-cms-package::account.page.passkey.devices.'.$key, $replace);

        return match (true) {
            $device !== null && $browser !== null => $text('browser_on_device', ['browser' => $browser, 'device' => $text($device)]),
            $device !== null => $text($device),
            $browser !== null => $browser,
            default => $text('unknown'),
        };
    }
}
