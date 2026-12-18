<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Actions\ConfirmWithCode;
use Made\CmsPackage\Access\Data\CodeConfirmation;
use Made\CmsPackage\Access\Enums\ConfirmationFailure;
use Made\CmsPackage\Access\Exceptions\ConfirmationRejected;
use Made\CmsPackage\Access\Models\ConfirmationCode;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Database\Factories\Access\ConfirmationCodeFactory;

beforeEach(function (): void {
    $this->editor = Editor::factory()->create();
});

function codeConfirmation(Editor $editor, string $code = ConfirmationCodeFactory::CODE, string $binding = ConfirmationCodeFactory::BINDING): CodeConfirmation
{
    return new CodeConfirmation($editor, $binding, $code);
}

it('confirms with the code from the mail, once', function (): void {
    $code = ConfirmationCode::factory()->for($this->editor)->create();

    ConfirmWithCode::run(codeConfirmation($this->editor));

    expect($code->fresh()?->consumed_at)->not->toBeNull()
        ->and(fn () => ConfirmWithCode::run(codeConfirmation($this->editor)))->toThrow(ConfirmationRejected::class);
});

it('refuses a wrong code, an expired one, one of another browser and one of another editor', function (Closure $code, Closure $confirmation): void {
    $code($this->editor);

    try {
        ConfirmWithCode::run($confirmation($this->editor));
        $this->fail('The code was accepted.');
    } catch (ConfirmationRejected $exception) {
        expect($exception->failure)->toBe(ConfirmationFailure::Code);
    }
})->with([
    'wrong code' => [fn (Editor $editor) => ConfirmationCode::factory()->for($editor)->create(), fn (Editor $editor) => codeConfirmation($editor, '000000')],
    'expired' => [fn (Editor $editor) => ConfirmationCode::factory()->for($editor)->expired()->create(), fn (Editor $editor) => codeConfirmation($editor)],
    'another browser' => [fn (Editor $editor) => ConfirmationCode::factory()->for($editor)->create(), fn (Editor $editor) => codeConfirmation($editor, binding: 'another-browser')],
    'another editor' => [fn (Editor $editor) => ConfirmationCode::factory()->create(), fn (Editor $editor) => codeConfirmation($editor)],
]);

it('stops a code after five wrong tries, also for the right code', function (): void {
    $code = ConfirmationCode::factory()->for($this->editor)->create();

    foreach (range(1, 5) as $try) {
        expect(fn () => ConfirmWithCode::run(codeConfirmation($this->editor, '000000')))->toThrow(ConfirmationRejected::class);
    }

    expect($code->fresh()?->attempts)->toBe(5)
        ->and(fn () => ConfirmWithCode::run(codeConfirmation($this->editor)))->toThrow(ConfirmationRejected::class);
});

it('counts every try, also of requests at the same time that read the code before', function (): void {
    ConfirmationCode::factory()->for($this->editor)->create(['attempts' => 4]);

    expect(fn () => ConfirmWithCode::run(codeConfirmation($this->editor, '000000')))->toThrow(ConfirmationRejected::class)
        ->and(fn () => ConfirmWithCode::run(codeConfirmation($this->editor)))->toThrow(ConfirmationRejected::class);
});

it('takes the newest code of the browser', function (): void {
    ConfirmationCode::factory()->for($this->editor)->create();
    $newest = ConfirmationCode::factory()->for($this->editor)->create();

    ConfirmWithCode::run(codeConfirmation($this->editor));

    expect($newest->fresh()?->consumed_at)->not->toBeNull();
});
