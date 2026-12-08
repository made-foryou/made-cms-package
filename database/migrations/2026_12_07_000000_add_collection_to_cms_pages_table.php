<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('cms_pages', 'collection')) {
            return;
        }

        Schema::table('cms_pages', function (Blueprint $table): void {
            // The key of the collection of an article (Collection), such as the news; empty for a page of the tree,
            // as every page that was there already is. An article hangs under the overview page of its collection.
            $table->string('collection', 100)->nullable()->after('type');
            $table->index('collection');
        });
    }

    public function down(): void
    {
        Schema::table('cms_pages', function (Blueprint $table): void {
            $table->dropIndex(['collection']);
            $table->dropColumn('collection');
        });
    }
};
