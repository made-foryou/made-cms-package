<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Launcher;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Made\CmsPackage\Access\Actions\CheckScreenAccess;
use Made\CmsPackage\Access\Actions\DecideTheme;
use Made\CmsPackage\Access\Actions\DescribeEditor;
use Made\CmsPackage\Access\Actions\FindRunningVersion;
use Made\CmsPackage\Access\Data\LauncherVisitor;
use Made\CmsPackage\Access\Data\ScreenVisit;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Access\Enums\Theme;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Data\EditMode;
use Made\CmsPackage\Http\Cookies\EditorDevice;
use Made\CmsPackage\Http\Cookies\ThemeCookie;

/**
 * Translates a request into the visitor the Access context decides on, and an editor into what the launcher shows of them.
 */
final class Visitor
{
    public static function of(Request $request): LauncherVisitor
    {
        return new LauncherVisitor(
            ip: $request->ip(),
            remembered: EditorDevice::remembered($request),
            editor: self::editor($request),
            editing: app(EditMode::class)->active,
            browserTheme: ThemeCookie::read($request),
        );
    }

    /**
     * The theme of the CMS for this request (DecideTheme): the account of a logged-in editor, else this browser.
     */
    public static function theme(Request $request): Theme
    {
        return DecideTheme::run(self::of($request));
    }

    /**
     * The theme of the account of this editor (DecideTheme), for the cookie of a login or a logout and the profile.
     */
    public static function themeOf(Editor $editor): Theme
    {
        return DecideTheme::run(new LauncherVisitor(ip: null, remembered: true, editor: $editor));
    }

    public static function editor(Request $request): ?Editor
    {
        $editor = $request->user(config()->string('made-cms-package.auth.guard'));

        return $editor instanceof Editor ? $editor : null;
    }

    /**
     * Whether the logged-in editor chooses the level of a heading in the edit shell: whoever opens Meta-overzicht
     * (Screen::MetaTags). The others edit the text of a heading only; the strip Actions keep its level for them.
     */
    public static function choosesHeadingLevels(Request $request): bool
    {
        return self::opens($request, Screen::MetaTags);
    }

    /**
     * Whether the logged-in editor opens a screen, for a link to it on another one; the route of the screen decides
     * for itself (EnsureScreenAccess).
     */
    public static function opens(Request $request, Screen $screen): bool
    {
        return CheckScreenAccess::run(new ScreenVisit(editor: self::editor($request), screen: $screen));
    }

    /**
     * The logged-in editor, or a message that the editor has to log in again.
     *
     * @throws ValidationException
     */
    public static function requireEditor(Request $request): Editor
    {
        return self::editor($request) ?? throw ValidationException::withMessages([
            'email' => __('made-cms-package::launcher.errors.expired'),
        ]);
    }

    /**
     * What the CMS and the launcher show of the logged-in editor: the first name and the initial of the avatar, and for
     * the account menu the whole name, the e-mail address, the roles in their order, the version of the CMS that runs
     * (null without notes for editors) and the theme of the account. Only the editor's own data, so it never reaches a
     * visitor.
     *
     * @return array{first_name: string|null, initial: string, name: string|null, email: string, roles: string, version: string|null, theme: string}|null
     */
    public static function profile(?Editor $editor): ?array
    {
        if ($editor === null) {
            return null;
        }

        $profile = DescribeEditor::run($editor);

        return [
            'first_name' => $profile->firstName,
            'initial' => $profile->initial,
            'name' => $profile->name,
            'email' => $profile->email,
            'roles' => implode(' · ', array_map(
                fn (Role $role): string => $role->label(),
                Role::ordered($editor->roles->all()),
            )),
            'version' => FindRunningVersion::run(),
            'theme' => self::themeOf($editor)->value,
        ];
    }
}
