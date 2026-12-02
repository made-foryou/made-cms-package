<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('cms_editors', 'whats_new_seen')) {
            return;
        }

        Schema::table('cms_editors', function (Blueprint $table): void {
            // The highest version whose notes the editor saw (MarkWhatsNewSeen). Null for the accounts that are there,
            // which counts as having seen 0.2.0, the last version before Wat is er nieuw (DescribeWhatsNew).
            $table->string('whats_new_seen', 32)->nullable()->after('two_factor_last_used_timestep');
        });
    }

    public function down(): void
    {
        Schema::table('cms_editors', function (Blueprint $table): void {
            $table->dropColumn('whats_new_seen');
        });
    }
};
