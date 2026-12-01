<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('cms_links', 'check_status')) {
            return;
        }

        Schema::table('cms_links', function (Blueprint $table): void {
            // What the check of an address found the last time (RecordLinkCheck): works, broken or cannot check, null
            // while it was never checked. A page, an email and a phone number are judged when they are read.
            $table->string('check_status', 16)->nullable()->after('ugc');
            // Why it did not work (LinkProblem), with the status the address answered and how long that took.
            $table->string('check_reason', 32)->nullable()->after('check_status');
            $table->unsignedSmallInteger('http_status')->nullable()->after('check_reason');
            $table->unsignedInteger('response_ms')->nullable()->after('http_status');
            // How many checks in a row found it broken: an address on another site is broken after the second.
            $table->unsignedTinyInteger('check_failures')->default(0)->after('response_ms');
            $table->timestamp('checked_at')->nullable()->after('check_failures');
        });
    }

    public function down(): void
    {
        Schema::table('cms_links', function (Blueprint $table): void {
            $table->dropColumn(['check_status', 'check_reason', 'http_status', 'response_ms', 'check_failures', 'checked_at']);
        });
    }
};
