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
            $table->timestamp('opens_at')->nullable()->after('is_open')->index();
            $table->timestamp('closes_at')->nullable()->after('opens_at')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('menus', function (Blueprint $table) {
            $table->dropIndex(['opens_at']);
            $table->dropIndex(['closes_at']);
            $table->dropColumn(['opens_at', 'closes_at']);
        });
    }
};
