<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->text('refund_account')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->string('refund_reference', 100)->nullable()->unique();
            $table->foreignId('refund_confirmed_by')->nullable()->constrained('users', 'id_user')->nullOnDelete();
        });

        DB::table('orders')->where('method', 2)->where('status', 0)->whereNull('paid_at')->update(['status' => 5]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('orders')->where('status', 5)->update(['status' => 0]);

        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('refund_confirmed_by');
            $table->dropUnique(['refund_reference']);
            $table->dropColumn(['refund_account', 'refunded_at', 'refund_reference']);
        });
    }
};
