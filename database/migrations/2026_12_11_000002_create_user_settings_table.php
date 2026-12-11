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
        Schema::create('user_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('access_password_hash')->nullable();
            $table->boolean('require_access_password')->default(false);
            $table->string('default_bank_code', 50)->nullable();
            $table->string('default_bank_account_number', 50)->nullable();
            $table->string('default_bank_account_name', 150)->nullable();
            $table->boolean('sepay_enabled')->default(false);
            $table->string('sepay_webhook_token', 64)->unique();
            $table->text('sepay_api_key')->nullable();
            $table->string('sepay_account_number', 50)->nullable();
            $table->string('sepay_sub_account', 50)->nullable();
            $table->string('sepay_payment_prefix', 20)->default('QR');
            $table->boolean('sepay_auto_confirm')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_settings');
    }
};
