<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The codes in a mail that confirm a logged-in editor before something sensitive (a new password). A table of
        // their own, apart from cms_login_codes, so a code that confirms can never log anybody in.
        Schema::create('cms_confirmation_codes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('editor_id')->constrained('cms_editors')->cascadeOnDelete();
            $table->string('code_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            // The browser that asked for the code: only there it confirms.
            $table->string('session_hash', 64);
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();
            $table->index(['editor_id', 'session_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_confirmation_codes');
    }
};
