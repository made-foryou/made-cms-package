<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // An editor changing their address: one row per request, with the code mailed to the new address and, once that
        // code matched, the link the old address got to undo the change. A table of its own, apart from
        // cms_login_codes, so the code can never log anybody in.
        Schema::create('cms_email_changes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('editor_id')->constrained('cms_editors')->cascadeOnDelete();
            $table->string('email');
            $table->string('previous_email');
            $table->string('code_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            // The browser that asked for the code: only there it changes the address.
            $table->string('session_hash', 64);
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            // No unique index: a unique column is never null, and a hash of 64 random characters does not collide.
            $table->string('undo_hash', 64)->nullable()->index();
            $table->timestamp('undo_expires_at')->nullable();
            $table->timestamp('undone_at')->nullable();
            $table->timestamps();
            $table->index(['editor_id', 'session_hash']);
            $table->index('previous_email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_email_changes');
    }
};
