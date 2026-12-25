<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            // The builder changes the draft. Visitors only see what was published.
            $table->longText('draft')->nullable();
            $table->unsignedInteger('draft_version')->default(0);
            $table->longText('published')->nullable();
            $table->timestamp('published_at')->nullable();
        });

        Schema::create('site_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('path')->unique();
            $table->unsignedSmallInteger('width');
            $table->unsignedSmallInteger('height');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_images');
        Schema::table('sites', function (Blueprint $table) {
            $table->dropColumn(['draft', 'draft_version', 'published', 'published_at']);
        });
    }
};
