<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

function robotsRulesMigration(): Migration
{
    return require __DIR__.'/../../../database/migrations/2026_11_28_000200_create_cms_robots_rules_table.php';
}

it('creates the table of the rules of robots.txt set in the CMS and takes it away again', function (): void {
    $columns = ['user_agent', 'path', 'note', 'created_by', 'created_at', 'updated_at'];

    expect(Schema::hasColumns('cms_robots_rules', $columns))->toBeTrue();

    robotsRulesMigration()->down();

    expect(Schema::hasTable('cms_robots_rules'))->toBeFalse();

    robotsRulesMigration()->up();

    expect(Schema::hasColumns('cms_robots_rules', $columns))->toBeTrue();
});
