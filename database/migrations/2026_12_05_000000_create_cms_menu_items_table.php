<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The pages of the menus the site names next to the main menu (made-cms-package.menus), each in an order of its
        // own. The main menu is no row here: it follows the tree of the pages (cms_pages.in_menu).
        Schema::create('cms_menu_items', function (Blueprint $table): void {
            $table->id();
            // The key of the menu in made-cms-package.menus; a key the site no longer names stays until a page leaves it.
            $table->string('menu', 100);
            // A deleted page keeps its rows, so restoring it puts it back; pruning it takes them along.
            $table->foreignId('page_id')->constrained('cms_pages')->cascadeOnDelete();
            // The place in the menu, 0 for the first.
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->unique(['menu', 'page_id']);
            $table->index(['menu', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_menu_items');
    }
};
