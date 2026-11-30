<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // An address of the site that sends its visitors on. Its address is its row in cms_routes (routable
        // cms_redirect), so an address is never a page and a redirect at once.
        Schema::create('cms_redirects', function (Blueprint $table): void {
            $table->id();
            // Where it sends its visitors: a destination of Links, so a redirect follows its page when it moves.
            $table->foreignId('link_id')->constrained('cms_links')->restrictOnDelete();
            // permanent (301) or temporary (302), RedirectType.
            $table->string('type', 16);
            // How it came about: by hand, after a page moved or was removed, or from the former site (RedirectOrigin).
            $table->string('origin', 16);
            // The last day a temporary redirect works, in the timezone of the app; after it the address is a dead
            // door, until the editor extends it, makes it permanent or removes it.
            $table->date('ends_on')->nullable();
            // When it last sent someone on, moved at most once a day.
            $table->timestamp('last_used_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('cms_editors')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_redirects');
    }
};
