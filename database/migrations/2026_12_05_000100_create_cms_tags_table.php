<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The labels an editor gives pages to find them back, in the CMS only: visitors and Google never see them.
        Schema::create('cms_tags', function (Blueprint $table): void {
            $table->id();
            // The name as an editor first typed it, its spaces squished.
            $table->string('name', 40);
            // The sha256 of the name in lowercase (TagName::key()): "Actie" and "actie" are one tag, and every database
            // compares the key the same way, also MySQL, whose collation would take "Café" for "Cafe".
            $table->char('key', 64)->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_tags');
    }
};
