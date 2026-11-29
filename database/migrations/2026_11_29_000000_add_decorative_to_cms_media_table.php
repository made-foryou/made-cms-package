<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('cms_media', 'decorative')) {
            return;
        }

        Schema::table('cms_media', function (Blueprint $table): void {
            // An image that is left without an alt text on purpose (a mood picture, a pattern): it renders with an
            // empty alt, so a screen reader passes it by, and it no longer counts as an image without one.
            $table->boolean('decorative')->default(false)->after('alt');
            // When the alt text was last given or the image made decorative, for "Wil je er een nakijken?".
            $table->timestamp('described_at')->nullable()->after('decorative');
        });

        // The files that have an alt text were described at their last change at the latest.
        DB::table('cms_media')->whereNotNull('alt')->update(['described_at' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('cms_media', function (Blueprint $table): void {
            $table->dropColumn(['decorative', 'described_at']);
        });
    }
};
