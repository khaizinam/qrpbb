<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('matched_order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->unsignedBigInteger('sepay_id')->unique();
            $table->string('gateway', 80);
            $table->string('account_number', 50);
            $table->string('sub_account', 50)->nullable();
            $table->string('code', 64)->nullable()->index();
            $table->text('content');
            $table->string('transfer_type', 16);
            $table->unsignedBigInteger('transfer_amount');
            $table->unsignedBigInteger('accumulated')->nullable();
            $table->string('reference_code', 120)->nullable();
            $table->timestamp('transaction_date')->nullable();
            $table->string('match_status', 32)->default('unmatched')->index();
            $table->json('raw_payload');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_transactions');
    }
};
