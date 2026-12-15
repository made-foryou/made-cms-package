<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('cms_links', 'media_id')) {
            return;
        }

        Schema::table('cms_links', function (Blueprint $table): void {
            // A document of the media library. The places that link there keep it in the library (cms_media_usages);
            // once it is gone after all the destination stays, without its file, so a link in an old version of a page
            // shows as broken instead of disappearing.
            $table->foreignId('media_id')->nullable()->after('page_id')->constrained('cms_media')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('cms_links', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('media_id');
        });
    }
};
