<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The versions of the CMS this site ran, each with the moment it first did: "bijgewerkt op" in Wat is er nieuw
        // is that moment, not the day of the release, because a site is updated when MADE and the client agree.
        Schema::create('cms_site_versions', function (Blueprint $table): void {
            $table->id();
            // The version with notes for editors that counts as running (FindRunningVersion), e.g. "0.3.0".
            $table->string('version', 32)->unique();
            $table->timestamp('first_ran_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_site_versions');
    }
};
