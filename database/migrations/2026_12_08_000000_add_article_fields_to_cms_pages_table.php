<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('cms_pages', 'author_id')) {
            return;
        }

        Schema::table('cms_pages', function (Blueprint $table): void {
            // The fields of an article of a collection; a page of the tree leaves them empty. The author is an editor;
            // the article keeps no name when that editor is removed.
            $table->foreignId('author_id')->nullable()->after('collection')->constrained('cms_editors')->nullOnDelete();
            // Whether visitors see the name of the author with the article.
            $table->boolean('author_shown')->default(true)->after('author_id');
            // The moment the article appeared: its first publication, kept when it is published again. It orders the
            // articles; the site shows it as a day.
            $table->timestamp('dated_at')->nullable()->after('author_shown');
            // One or two sentences for the list of articles; Content holds the limit.
            $table->string('summary')->nullable()->after('dated_at');
            // The photo of the article. Its place in cms_media_usages keeps the file in the library; the key is the
            // last guard.
            $table->foreignId('photo_id')->nullable()->after('summary')->constrained('cms_media')->restrictOnDelete();
        });

        // An article that was there already was written by whoever created it, and appeared when it was published;
        // its first publication is not kept, its last is the closest there is.
        DB::table('cms_pages')
            ->whereNotNull('collection')
            ->update(['author_id' => DB::raw('created_by')]);

        DB::table('cms_pages')
            ->whereNotNull('collection')
            ->where('status', 'published')
            ->update(['dated_at' => DB::raw('published_at')]);
    }

    public function down(): void
    {
        Schema::table('cms_pages', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('photo_id');
            $table->dropConstrainedForeignId('author_id');
            $table->dropColumn(['author_shown', 'dated_at', 'summary']);
        });
    }
};
