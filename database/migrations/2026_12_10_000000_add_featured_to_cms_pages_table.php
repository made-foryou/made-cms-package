<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('cms_pages', 'featured')) {
            return;
        }

        Schema::table('cms_pages', function (Blueprint $table): void {
            // Whether an article stands at the top of the overview, above newer articles; it holds at once, outside
            // the draft, and stays when the article is taken off the site. A page of the tree leaves it off.
            $table->boolean('featured')->default(false)->after('dated_at');
        });
    }

    public function down(): void
    {
        Schema::table('cms_pages', function (Blueprint $table): void {
            $table->dropColumn('featured');
        });
    }
};
