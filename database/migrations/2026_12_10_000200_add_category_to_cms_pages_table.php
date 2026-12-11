<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('cms_pages', 'category_id')) {
            return;
        }

        Schema::table('cms_pages', function (Blueprint $table): void {
            // The one category of an article, or none; a page of the tree leaves it empty. The articles that are there
            // when the first category is made stay without one. Taking a category away moves its articles first; the
            // key is the last guard.
            $table->foreignId('category_id')->nullable()->after('featured')->constrained('cms_categories')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('cms_pages', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('category_id');
        });
    }
};
