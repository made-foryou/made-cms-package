<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The Disallow rules of robots.txt an editor set in the CMS, below those of the developer in config.
        Schema::create('cms_robots_rules', function (Blueprint $table): void {
            $table->id();
            // The robot it is for, as robots.txt names it: "*" for every robot.
            $table->string('user_agent', 64)->default('*');
            // The pattern of the paths it keeps the robot away from, with * and $ as Google reads them.
            $table->string('path');
            // Why the rule is there, for the editor and the colleagues after a year.
            $table->string('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('cms_editors')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_robots_rules');
    }
};
