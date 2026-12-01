<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('cms_redirects', 'from_page_id')) {
            return;
        }

        Schema::table('cms_redirects', function (Blueprint $table): void {
            // The page whose address it was: the page that moved away from it or was removed. A redirect may send its
            // visitors elsewhere since (its page was removed with a destination), so where it goes does not say this.
            // Empty for a redirect made by hand, from the former site or before; it stays when the page goes for good.
            $table->foreignId('from_page_id')->nullable()->after('origin')->constrained('cms_pages')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('cms_redirects', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('from_page_id');
        });
    }
};
