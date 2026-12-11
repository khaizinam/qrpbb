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
        Schema::create('group_bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_id')->constrained()->cascadeOnDelete();
            $table->string('title', 200);
            $table->date('bill_date')->index();
            $table->string('status', 20)->default('open')->index();
            $table->unsignedBigInteger('actual_bill_amount')->default(0);
            $table->unsignedBigInteger('extra_fee')->default(0);
            $table->unsignedBigInteger('discount_amount')->default(0);
            $table->unsignedBigInteger('final_bill_amount')->default(0);
            $table->unsignedBigInteger('total_ordered_amount')->default(0);
            $table->unsignedBigInteger('total_confirmed_amount')->default(0);
            $table->bigInteger('discrepancy_amount')->default(0);
            $table->string('bill_reference', 120)->nullable();
            $table->string('bill_image_path', 255)->nullable();
            $table->text('note')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('last_reconciled_at')->nullable();
            $table->timestamps();

            $table->index(['menu_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('group_bills');
    }
};
