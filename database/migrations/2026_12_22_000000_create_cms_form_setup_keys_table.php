<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The keys of the forms the code of the site set up (SetUpForm), each once. A key outlives its form: when an
        // editor removes the form, the next deploy sees the key here and leaves the form away.
        Schema::create('cms_form_setup_keys', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 60)->unique();
            $table->foreignId('form_id')->nullable()->constrained('cms_forms')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_form_setup_keys');
    }
};
