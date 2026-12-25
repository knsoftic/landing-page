<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Prices are whole numbers in the smallest unit of the currency, like in the stores. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subdomain_requests', function (Blueprint $table) {
            $table->unsignedBigInteger('price')->default(0);
            $table->char('currency', 3)->default('PKR');
            $table->timestamp('pay_until')->nullable();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subdomain_request_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('amount');
            $table->char('currency', 3);
            $table->string('method', 60);
            $table->string('reference', 60)->index();
            $table->string('sender', 80);
            $table->string('receipt', 80)->nullable();
            $table->string('status', 10)->default('waiting');
            $table->string('note', 500)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::table('subdomain_requests', fn (Blueprint $table) => $table->dropColumn(['price', 'currency', 'pay_until']));
    }
};
