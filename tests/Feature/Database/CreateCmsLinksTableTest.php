<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Made\CmsPackage\Content\Models\Page;

function linksMigration(): Migration
{
    return require __DIR__.'/../../../database/migrations/2026_11_30_000000_create_cms_links_table.php';
}

/**
 * @return array<string, mixed>
 */
function linkRow(string $key, ?int $pageId = null): array
{
    return ['kind' => $pageId === null ? 'address' : 'page', 'target_key' => $key, 'page_id' => $pageId, 'url' => $pageId === null ? 'https://example.org' : null];
}

it('creates the table of the destinations of links and takes it away again', function (): void {
    $columns = ['kind', 'target_key', 'page_id', 'url', 'email', 'subject', 'phone', 'new_tab', 'nofollow', 'sponsored', 'ugc', 'created_at', 'updated_at'];
    // The redirects, the places of links and the thank-you pages of forms point at the destinations, so they go
    // first and come back last.
    $redirects = require __DIR__.'/../../../database/migrations/2026_11_30_000200_create_cms_redirects_table.php';
    $fromPage = require __DIR__.'/../../../database/migrations/2026_12_01_000000_add_from_page_id_to_cms_redirects_table.php';
    $usages = require __DIR__.'/../../../database/migrations/2026_11_30_000100_create_cms_link_usages_table.php';
    $forms = require __DIR__.'/../../../database/migrations/2026_12_21_000000_create_cms_forms_table.php';
    $formFields = require __DIR__.'/../../../database/migrations/2026_12_21_000100_create_cms_form_fields_table.php';
    $formSubmissions = require __DIR__.'/../../../database/migrations/2026_12_21_000200_create_cms_form_submissions_table.php';
    $formSetupKeys = require __DIR__.'/../../../database/migrations/2026_12_22_000000_create_cms_form_setup_keys_table.php';
    $tallies = require __DIR__.'/../../../database/migrations/2026_12_22_000100_create_cms_form_tallies_table.php';

    expect(Schema::hasColumns('cms_links', $columns))->toBeTrue();

    $tallies->down();
    $formSetupKeys->down();
    $formSubmissions->down();
    $formFields->down();
    $forms->down();
    $redirects->down();
    $usages->down();
    linksMigration()->down();

    expect(Schema::hasTable('cms_links'))->toBeFalse();

    linksMigration()->up();
    $usages->up();
    $redirects->up();
    $fromPage->up();
    $forms->up();
    $formFields->up();
    $formSubmissions->up();
    $formSetupKeys->up();
    $tallies->up();

    expect(Schema::hasColumns('cms_links', $columns))->toBeTrue();
});

it('holds every destination once', function (): void {
    DB::table('cms_links')->insert(linkRow(str_repeat('a', 64)));

    expect(fn () => DB::transaction(fn () => DB::table('cms_links')->insert(linkRow(str_repeat('a', 64)))))->toThrow(QueryException::class)
        ->and(DB::table('cms_links')->count())->toBe(1);
});

it('keeps a destination whose page is removed for good, without its page', function (): void {
    $page = Page::factory()->create();
    DB::table('cms_links')->insert(linkRow(str_repeat('b', 64), $page->id));

    $page->forceDelete();

    expect(DB::table('cms_links')->value('page_id'))->toBeNull();
});
