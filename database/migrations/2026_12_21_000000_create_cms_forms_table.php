<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The forms of the site: a key that never changes (a site finds its form by it), a name, a state (draft, open,
        // closed) and what happens with a submission. Without an address of its own a form mails to the default
        // address of the site at the moment it mails. The thank-you page is a destination of cms_links.
        Schema::create('cms_forms', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 60)->unique();
            $table->string('name', 100);
            $table->string('state', 16)->index();
            $table->string('purpose', 255)->nullable();
            $table->string('mail_to', 254)->nullable();
            $table->boolean('confirms')->default(true);
            $table->string('after_sending', 16)->default('message');
            $table->text('thanks_message')->nullable();
            $table->foreignId('thanks_link_id')->nullable()->constrained('cms_links')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('cms_editors')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('cms_editors')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_forms');
    }
};
