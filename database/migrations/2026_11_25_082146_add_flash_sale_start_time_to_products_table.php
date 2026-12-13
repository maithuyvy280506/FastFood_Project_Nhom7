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
        if (Schema::hasColumn('products', 'flash_sale_start_time')) {
            return;
        }

        Schema::table('products', function (Blueprint $table) {
            $table->dateTime('flash_sale_start_time')->nullable()->after('isFlashSale');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('flash_sale_start_time');
        });
    }
};
