<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The passkeys an editor logs in with: the public key and counter of each, as WebAuthn stores them (record),
        // and a name only the editor sees. The id of a passkey may be long, so it is found by its sha256.
        Schema::create('cms_passkeys', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('editor_id')->constrained('cms_editors')->cascadeOnDelete();
            $table->text('credential_id');
            $table->char('credential_hash', 64)->unique();
            $table->text('record');
            $table->string('name', 60);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
            $table->index(['editor_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_passkeys');
    }
};
