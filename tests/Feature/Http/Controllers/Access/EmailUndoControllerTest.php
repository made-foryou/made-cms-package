<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Notification;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\EmailChange;
use Made\CmsPackage\Database\Factories\Access\EmailChangeFactory;

beforeEach(function (): void {
    Notification::fake();
    config(['app.url' => 'http://localhost', 'app.name' => 'Voorbeeldsite']);
    $this->editor = Editor::factory()->withTwoFactor()->create(['email' => 'new@example.org']);
    $this->change = EmailChange::factory()->for($this->editor)->confirmed()->create([
        'email' => 'new@example.org',
        'previous_email' => 'old@example.org',
    ]);
    $this->link = 'made-cms/email/undo/'.EmailChangeFactory::UNDO_TOKEN;
});

it('only shows what the button does when the link is opened, so a mail scanner changes nothing', function (): void {
    $this->get($this->link)
        ->assertOk()
        ->assertSee('Was jij dit niet?')
        ->assertSee('Iemand zette het e-mailadres van je account om naar new@example.org. Met de knop zet je het terug naar old@example.org.')
        ->assertSee('Zet mijn account terug')
        ->assertSee('Hij werkt 24 uur en één keer.')
        ->assertSee('<form method="post" action="/'.$this->link.'"', false)
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'no-referrer')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

    expect($this->editor->fresh()?->email)->toBe('new@example.org')
        ->and($this->change->fresh()?->undone_at)->toBeNull();
});

it('puts the old address back with the button, without logging anyone in', function (): void {
    $this->post($this->link)
        ->assertOk()
        ->assertSee('Je account is teruggezet.')
        ->assertSee('Je logt in met een code op old@example.org.')
        ->assertSee('Weet je niet wie dit deed?')
        ->assertSee('href="/made-cms"', false)
        ->assertDontSee('<form', false)
        ->assertHeader('Cache-Control', 'no-store, private');

    expect($this->editor->fresh()?->email)->toBe('old@example.org')
        ->and($this->editor->fresh()?->password)->toBeNull()
        ->and(auth('made-cms')->check())->toBeFalse();
});

it('says the link expired or was used, the same for each', function (Closure $link): void {
    $this->get($link())
        ->assertStatus(410)
        ->assertSee('Deze link is verlopen of al gebruikt.')
        ->assertSee('href="/made-cms"', false)
        ->assertDontSee('old@example.org')
        ->assertDontSee('<form', false);
})->with([
    'used' => [function (): string {
        test()->post(test()->link)->assertOk();

        return test()->link;
    }],
    'after a day' => [function (): string {
        test()->travel(24)->hours();

        return test()->link;
    }],
    'not a link' => [fn (): string => 'made-cms/email/undo/'.str_repeat('x', 64)],
]);

it('answers the button of a link that expired or was used the same way', function (): void {
    $this->post($this->link)->assertOk();

    $this->post($this->link)
        ->assertStatus(410)
        ->assertSee('Deze link is verlopen of al gebruikt.');
});

it('limits how often the button is pressed from one network', function (): void {
    foreach (range(1, 10) as $try) {
        $this->post('made-cms/email/undo/'.str_repeat('y', 64))->assertStatus(410);
    }

    $this->post($this->link)->assertTooManyRequests();

    expect($this->editor->fresh()?->email)->toBe('new@example.org');
});
