<?php

declare(strict_types=1);

use Illuminate\Auth\GenericUser;
use Made\CmsPackage\Access\Models\Editor;

it('logs out a session that started before the password changed, and only on this device', function (): void {
    $editor = Editor::factory()->create(['sessions_valid_from' => now(), 'remember_token' => 'van-een-ander-apparaat']);

    $this->actingAs($editor, 'made-cms')
        ->withSession(['made-cms-package.editor.started_at' => now()->subMinute()->getTimestamp(), 'made-cms-package.editor.verified_at' => now()->subMinute()->getTimestamp()])
        ->get('made-cms/start')
        ->assertRedirect(route('made-cms-package.login'))
        ->assertSessionMissing('made-cms-package.editor.verified_at');

    expect(auth('made-cms')->check())->toBeFalse()
        ->and($editor->fresh()?->getRememberToken())->toBe('van-een-ander-apparaat');
});

it('keeps a session that started when or after the password changed', function (int $seconds): void {
    $editor = Editor::factory()->create(['sessions_valid_from' => now()]);

    $this->actingAs($editor, 'made-cms')
        ->withSession(['made-cms-package.editor.started_at' => now()->addSeconds($seconds)->getTimestamp()])
        ->get('made-cms/start')
        ->assertOk();
})->with(['the same second' => [0], 'later' => [30]]);

it('keeps a session from before the update while the password never changed, and notes its start', function (): void {
    $this->freezeSecond();

    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('made-cms/start')
        ->assertOk()
        ->assertSessionHas('made-cms-package.editor.started_at', now()->getTimestamp())
        ->assertSessionMissing('made-cms-package.editor.verified_at');
});

it('logs out a session without its start once the password changed', function (): void {
    $this->actingAs(Editor::factory()->create(['sessions_valid_from' => now()->subDay()]), 'made-cms')
        ->get('made-cms/start')
        ->assertRedirect(route('made-cms-package.login'));
});

it('lets a remembered login in, with its start noted but not as confirmed', function (): void {
    $this->freezeSecond();

    $editor = Editor::factory()->create(['sessions_valid_from' => now()->subDay()]);
    [$name, $value] = rememberCookieOf($editor);

    $this->withCookie($name, $value)
        ->get('made-cms/start')
        ->assertOk()
        ->assertSessionHas('made-cms-package.editor.started_at', now()->getTimestamp())
        ->assertSessionMissing('made-cms-package.editor.verified_at');
});

it('leaves the user of the site logged in', function (): void {
    $siteUser = new GenericUser(['id' => 7]);
    auth('web')->setUser($siteUser);

    $this->actingAs(Editor::factory()->create(['sessions_valid_from' => now()]), 'made-cms')
        ->withSession(['made-cms-package.editor.started_at' => now()->subHour()->getTimestamp()])
        ->get('made-cms/start');

    expect(auth('made-cms')->check())->toBeFalse()
        ->and(auth('web')->user())->toBe($siteUser);
});
