<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // What a visitor sent with a form, stored before it is mailed, so a mail that fails loses nothing. A form that
        // only mails takes the row away once the mail is out, and after 30 days when it never got out. The answers are
        // kept by the key of their field, encrypted with the key of the app, so a copy of the database does not show
        // them: a long text, as encrypted JSON grows to several times what was sent. The failure is a reason of the
        // CMS's own, never the message of the mailer.
        Schema::create('cms_form_submissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('form_id')->constrained('cms_forms')->cascadeOnDelete();
            $table->longText('answers');
            $table->string('sent_from', 255)->nullable();
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('last_attempt_at')->nullable();
            $table->string('last_failure', 32)->nullable();
            $table->timestamp('next_attempt_at')->nullable();
            $table->timestamp('claimed_until')->nullable();
            $table->timestamps();
            $table->index('next_attempt_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_form_submissions');
    }
};
