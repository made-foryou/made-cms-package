<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('cms_editors', 'theme')) {
            return;
        }

        Schema::table('cms_editors', function (Blueprint $table): void {
            // The theme of the CMS the editor chose (Access\Enums\Theme): system follows the computer or phone.
            $table->string('theme', 16)->default('system')->after('whats_new_seen');
        });
    }

    public function down(): void
    {
        Schema::table('cms_editors', function (Blueprint $table): void {
            $table->dropColumn('theme');
        });
    }
};
