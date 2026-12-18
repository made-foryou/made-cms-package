<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('cms_editors', 'password_changed_at')) {
            return;
        }

        Schema::table('cms_editors', function (Blueprint $table): void {
            // When the editor last set or changed the password; null for a password from before this column.
            $table->timestamp('password_changed_at')->nullable()->after('password');
            // A session of the editor that started before this moment is logged out (a new or removed password). Null
            // for an account whose sessions all count, so the update logs nobody out.
            $table->timestamp('sessions_valid_from')->nullable()->after('remember_token');
        });
    }

    public function down(): void
    {
        Schema::table('cms_editors', function (Blueprint $table): void {
            $table->dropColumn(['password_changed_at', 'sessions_valid_from']);
        });
    }
};
