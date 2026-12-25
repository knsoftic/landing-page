<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Prices are whole numbers in the smallest unit of the currency, so 150 rupees are 15000. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->json('store')->nullable();
        });

        Schema::create('product_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->string('slug', 70);
            $table->timestamps();
            $table->unique(['site_id', 'slug']);
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 120);
            $table->string('slug', 140);
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price');
            $table->unsignedBigInteger('old_price')->nullable();
            $table->json('images');
            $table->json('options');
            $table->unsignedInteger('stock')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_sample')->default(false);
            $table->timestamps();
            $table->unique(['site_id', 'slug']);
        });

        Schema::create('discounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('code', 30);
            $table->string('type', 10);
            $table->unsignedBigInteger('value');
            $table->unsignedBigInteger('minimum')->default(0);
            $table->unsignedInteger('limit')->nullable();
            $table->unsignedInteger('used')->default(0);
            $table->date('ends_on')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['site_id', 'code']);
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->string('token', 32)->unique();
            $table->string('status', 12)->default('new');
            $table->string('name', 80);
            $table->string('phone', 30);
            $table->string('email', 160)->nullable();
            $table->string('address', 300);
            $table->string('city', 80);
            $table->string('note', 500)->nullable();
            $table->string('payment', 10);
            $table->timestamp('paid_at')->nullable();
            $table->char('currency', 3);
            $table->unsignedBigInteger('subtotal');
            $table->unsignedBigInteger('discount')->default(0);
            $table->string('discount_code', 30)->nullable();
            $table->unsignedBigInteger('delivery')->default(0);
            $table->unsignedBigInteger('total');
            $table->string('ip', 45)->nullable();
            $table->timestamps();
            $table->unique(['site_id', 'number']);
            $table->index(['site_id', 'status']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 120);
            $table->string('option', 200)->nullable();
            $table->string('image', 120)->nullable();
            $table->unsignedBigInteger('price');
            $table->unsignedInteger('quantity');
        });
    }

    public function down(): void
    {
        foreach (['order_items', 'orders', 'discounts', 'products', 'product_categories'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('sites', fn (Blueprint $table) => $table->dropColumn('store'));
    }
};
