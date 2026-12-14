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
            $table->boolean('is_starred')->default(false)->after('is_open')->index();
            $table->index(['is_starred', 'user_id', 'created_at'], 'menus_bank_lookup_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('menus', function (Blueprint $table) {
            $table->dropIndex('menus_bank_lookup_idx');
            $table->dropIndex(['is_starred']);
            $table->dropColumn('is_starred');
        });
    }
};
