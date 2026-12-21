<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The fields of a form in their order. A field the editor removes keeps its row and its key (removed_at), so
        // what was sent with it can still name it, and no new field ever gets the key of an old one. The settings of
        // a field depend on its kind.
        Schema::create('cms_form_fields', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('form_id')->constrained('cms_forms')->cascadeOnDelete();
            $table->string('key', 60);
            $table->string('kind', 32);
            $table->string('label', 255);
            $table->text('help')->nullable();
            $table->boolean('required')->default(false);
            $table->json('settings');
            $table->unsignedInteger('position');
            $table->timestamp('removed_at')->nullable();
            $table->timestamps();
            $table->unique(['form_id', 'key']);
            $table->index(['form_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_form_fields');
    }
};
