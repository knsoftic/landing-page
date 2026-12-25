<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10);
            $table->string('page', 120);
            $table->string('label', 120)->nullable();
            $table->string('target', 300)->nullable();
            $table->string('source', 100)->nullable();
            $table->char('visitor', 16);
            $table->string('ip', 45)->nullable();
            $table->char('country', 2)->nullable();
            $table->string('device', 10);
            $table->string('browser', 30);
            $table->string('system', 20);
            $table->timestamp('created_at');
            $table->index(['site_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_events');
    }
};
