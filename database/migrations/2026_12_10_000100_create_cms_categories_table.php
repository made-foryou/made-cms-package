<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The categories of the articles of a collection, such as Clubnieuws or Jeugd: visitors see the one of an
        // article and filter on it. An editor makes them, names them and puts them in an order of their own.
        Schema::create('cms_categories', function (Blueprint $table): void {
            $table->id();
            // The key of the collection the category belongs to, as cms_pages.collection holds it.
            $table->string('collection', 100);
            // The name as an editor typed it last, its spaces squished.
            $table->string('name', 40);
            // The sha256 of the name in lowercase (CategoryName::key()): "Jeugd" and "jeugd" are one category, and every
            // database compares the key the same way.
            $table->char('name_key', 64);
            // The key of the category in the address of the site (/nieuws?categorie=jeugd), made from its first name
            // and kept when it is renamed.
            $table->string('slug', 60);
            // The place in the order of the editor, from 0.
            $table->unsignedInteger('position');
            $table->timestamps();

            $table->unique(['collection', 'name_key']);
            $table->unique(['collection', 'slug']);
            $table->index(['collection', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_categories');
    }
};
