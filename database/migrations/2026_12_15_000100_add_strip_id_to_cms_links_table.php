<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('cms_links', 'strip_id')) {
            return;
        }

        Schema::table('cms_links', function (Blueprint $table): void {
            // A strip on the page of page_id, by the id it keeps for its life. No foreign key: a strip is no row. Once
            // it is gone from the page the destination stays, so a link to it shows as broken instead of disappearing.
            $table->string('strip_id', 64)->nullable()->after('page_id');
        });
    }

    public function down(): void
    {
        Schema::table('cms_links', function (Blueprint $table): void {
            $table->dropColumn('strip_id');
        });
    }
};
