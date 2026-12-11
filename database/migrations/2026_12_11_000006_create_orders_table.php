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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_id')->constrained()->cascadeOnDelete();
            $table->foreignId('group_bill_id')->nullable()->constrained('group_bills')->nullOnDelete();
            $table->string('order_code', 32)->unique();
            $table->string('guest_token', 64)->nullable()->index();
            $table->string('customer_name', 120);
            $table->text('note')->nullable();
            $table->unsignedBigInteger('total_amount');
            $table->string('payment_status', 32)->default('awaiting_payment')->index();
            $table->string('payment_method', 32)->default('sepay_qr');
            $table->unsignedBigInteger('paid_amount')->nullable();
            $table->string('transfer_reference', 255)->nullable();
            $table->string('receipt_image_path', 255)->nullable();
            $table->text('reconcile_note')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();

            $table->index(['menu_id', 'group_bill_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
