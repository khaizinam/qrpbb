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
        Schema::table('menus', function (Blueprint $table) {
            $table->index(['user_id', 'created_at'], 'menus_user_id_created_at_index');
            $table->index(['user_id', 'menu_date'], 'menus_user_id_menu_date_index');
            $table->index(['user_id', 'title'], 'menus_user_id_title_index');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->index(['menu_id', 'payment_status'], 'orders_menu_id_payment_status_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('menus', function (Blueprint $table) {
            $table->dropIndex('menus_user_id_created_at_index');
            $table->dropIndex('menus_user_id_menu_date_index');
            $table->dropIndex('menus_user_id_title_index');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_menu_id_payment_status_index');
        });
    }
};
