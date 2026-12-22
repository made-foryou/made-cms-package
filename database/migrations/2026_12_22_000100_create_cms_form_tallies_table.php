<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // How many submissions a form got, per day: counts only, never what was sent or by whom. A submission goes once
        // its mail is out, its count stays. When the last one came in stands here and not on the form: receiving a
        // submission holds a shared lock on the form, and two at once would wait for each other to write there.
        Schema::create('cms_form_tallies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('form_id')->constrained('cms_forms')->cascadeOnDelete();
            // The day in the timezone of the app.
            $table->date('day');
            // What became of it (SubmissionOutcome): received.
            $table->string('outcome', 16);
            $table->unsignedInteger('count')->default(0);
            $table->timestamp('last_at')->nullable();
            $table->unique(['form_id', 'day', 'outcome']);
            $table->index(['day', 'outcome']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_form_tallies');
    }
};
