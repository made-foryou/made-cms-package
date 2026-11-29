<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Builders\CmsRobotsRuleBuilder;
use Made\CmsPackage\Content\Models\CmsRobotsRule;

it('uses the custom builder for the rules of robots.txt', function (): void {
    expect(CmsRobotsRule::query())->toBeInstanceOf(CmsRobotsRuleBuilder::class);
});

it('reads a stored rule in its own types', function (): void {
    $editor = Editor::factory()->create();
    $rule = CmsRobotsRule::factory()->create([
        'user_agent' => 'Googlebot',
        'path' => '/*?sort=',
        'note' => 'Sorteervarianten van de teamlijst.',
        'created_by' => $editor->id,
    ]);

    $stored = CmsRobotsRule::query()->findOrFail($rule->id);

    expect($stored->user_agent)->toBe('Googlebot')
        ->and($stored->path)->toBe('/*?sort=')
        ->and($stored->note)->toBe('Sorteervarianten van de teamlijst.')
        ->and($stored->created_by)->toBe($editor->id);
});

it('is for every robot unless it names one', function (): void {
    expect(CmsRobotsRule::factory()->create()->refresh()->user_agent)->toBe('*');
});

it('keeps a rule when the editor who set it is removed', function (): void {
    $editor = Editor::factory()->create();
    $rule = CmsRobotsRule::factory()->create(['created_by' => $editor->id]);

    $editor->delete();

    expect($rule->refresh()->created_by)->toBeNull();
});

it('lists the rules in the order they were set', function (): void {
    $first = CmsRobotsRule::factory()->create(['path' => '/zoeken']);
    $second = CmsRobotsRule::factory()->create(['path' => '/api/']);

    expect(CmsRobotsRule::query()->inOrder()->pluck('id')->all())->toBe([$first->id, $second->id]);
});
