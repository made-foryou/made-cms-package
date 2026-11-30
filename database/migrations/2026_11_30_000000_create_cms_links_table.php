<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per destination of a link on the site, each once: every place that links there points at it and may
        // differ from its default. Only the Content Actions write it (ResolveLink).
        Schema::create('cms_links', function (Blueprint $table): void {
            $table->id();
            // What kind of destination it is: page, address, email or phone (LinkKind).
            $table->string('kind', 16);
            // The sha256 of the destination in its normalised form (LinkTarget::key()): an address may be 2048
            // characters long, which an index cannot hold.
            $table->char('target_key', 64)->unique();
            // A page of the site; it stays when the page is removed for good, without its page, so the places that
            // link there show as broken instead of disappearing.
            $table->foreignId('page_id')->nullable()->constrained('cms_pages')->nullOnDelete();
            $table->string('url', 2048)->nullable();
            $table->string('email')->nullable();
            // The subject of an email belongs to the destination: another subject is another destination.
            $table->string('subject')->nullable();
            // Only "+" and digits.
            $table->string('phone', 32)->nullable();
            // The default of every place that links here; a place may differ from it.
            $table->boolean('new_tab')->default(false);
            $table->boolean('nofollow')->default(false);
            $table->boolean('sponsored')->default(false);
            $table->boolean('ugc')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_links');
    }
};
