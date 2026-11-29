<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per place a link is on: a field of a strip in a version of a page. The Content Actions keep it in
        // step with cms_pages (SyncLinkUsage); made-cms:links builds it again from there.
        Schema::create('cms_link_usages', function (Blueprint $table): void {
            $table->id();
            // A destination with a place is never deleted.
            $table->foreignId('link_id')->constrained('cms_links')->restrictOnDelete();
            // A deleted page keeps its rows until it is removed for good.
            $table->foreignId('page_id')->constrained('cms_pages')->cascadeOnDelete();
            // "draft" for draft_strips, "published" for strips.
            $table->string('version', 16);
            $table->string('strip_id');
            // The key of the strip type, so the place is named from the catalogue without reading the strips.
            $table->string('strip_type');
            // The path of the link in the strip: "gaat_naar", "knop.link", or "kaarten.{id}.link" in an item of a list.
            $table->string('field');
            // The text the link has here: the text of a button, else the summary of its item or strip, else the label.
            $table->string('text')->nullable();
            // Where that text comes from (LinkTextSource): button, summary or label.
            $table->string('text_source', 16);
            // Whether the place differs from the default of its destination (a new tab, rel).
            $table->boolean('deviates')->default(false);
            $table->unique(['page_id', 'version', 'strip_id', 'field'], 'cms_link_usages_place_unique');
            $table->index(['link_id', 'page_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_link_usages');
    }
};
