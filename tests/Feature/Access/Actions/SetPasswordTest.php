<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Made\CmsPackage\Access\Actions\SetPassword;
use Made\CmsPackage\Access\Data\NewPassword;
use Made\CmsPackage\Access\Enums\PasswordRequirement;
use Made\CmsPackage\Access\Events\PasswordChanged;
use Made\CmsPackage\Access\Exceptions\PasswordRejected;
use Made\CmsPackage\Access\Models\Editor;

beforeEach(function (): void {
    config()->set('made-cms-package.passwords.uncompromised', false);
    Event::fake([PasswordChanged::class]);
    $this->freezeTime();
});

it('changes the password, notes when, and logs out every other device', function (): void {
    $editor = Editor::factory()->create(['remember_token' => 'remembered-elsewhere']);

    SetPassword::run(new NewPassword($editor, 'een nieuwe lange zin', keepRemembered: false, userAgent: 'Safari'));

    $fresh = $editor->fresh();

    expect(Hash::check('een nieuwe lange zin', (string) $fresh?->password))->toBeTrue()
        ->and($fresh?->password_changed_at?->getTimestamp())->toBe(now()->getTimestamp())
        ->and($fresh?->sessions_valid_from?->getTimestamp())->toBe(now()->getTimestamp())
        ->and($fresh?->remember_token)->toBeNull();

    Event::assertDispatched(PasswordChanged::class, fn (PasswordChanged $event): bool => $event->editor->is($editor)
        && $event->replaced
        && $event->userAgent === 'Safari');
});

it('sets a first password and tells it was not there before', function (): void {
    $editor = Editor::factory()->withoutPassword()->create();

    SetPassword::run(new NewPassword($editor, 'een nieuwe lange zin', keepRemembered: false, userAgent: null));

    expect($editor->fresh()?->password)->not->toBeNull();

    Event::assertDispatched(PasswordChanged::class, fn (PasswordChanged $event): bool => ! $event->replaced);
});

it('keeps this device remembered with a new token when it was', function (): void {
    $editor = Editor::factory()->create(['remember_token' => 'remembered-elsewhere']);
    auth('made-cms')->login($editor, true);
    Cookie::flushQueuedCookies();

    SetPassword::run(new NewPassword($editor, 'een nieuwe lange zin', keepRemembered: true, userAgent: null));

    $token = $editor->fresh()?->remember_token;

    expect($token)->not->toBeNull()->not->toBe('remembered-elsewhere')
        ->and(Cookie::hasQueued(auth('made-cms')->getRecallerName()))->toBeTrue()
        ->and(auth('made-cms')->user()?->is($editor))->toBeTrue();
});

it('refuses a password that does not meet the requirements and changes nothing', function (): void {
    $editor = Editor::factory()->create(['name' => 'Sanne de Vries', 'remember_token' => 'remembered-elsewhere']);
    $hash = $editor->password;

    try {
        SetPassword::run(new NewPassword($editor, 'Sanne de Vries', keepRemembered: false, userAgent: null));
        $this->fail('The password was accepted.');
    } catch (PasswordRejected $exception) {
        expect($exception->failed)->toBe([PasswordRequirement::NotNameOrEmail]);
    }

    expect($editor->fresh()?->password)->toBe($hash)
        ->and($editor->fresh()?->remember_token)->toBe('remembered-elsewhere')
        ->and($editor->fresh()?->sessions_valid_from)->toBeNull();

    Event::assertNotDispatched(PasswordChanged::class);
});
