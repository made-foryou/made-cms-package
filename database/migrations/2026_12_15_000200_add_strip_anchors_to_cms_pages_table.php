<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('cms_pages', 'strip_anchors')) {
            return;
        }

        Schema::table('cms_pages', function (Blueprint $table): void {
            // The anchor of every strip of the page by its id ({"<strip id>": "over-ons"}), fixed the first time the
            // page changes. Null until then: the package works out the same anchors (AnchorStrips).
            $table->json('strip_anchors')->nullable()->after('draft_strips');
        });
    }

    public function down(): void
    {
        Schema::table('cms_pages', function (Blueprint $table): void {
            $table->dropColumn('strip_anchors');
        });
    }
};
