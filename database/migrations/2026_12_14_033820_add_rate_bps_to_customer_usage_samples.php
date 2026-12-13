<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_usage_samples', function (Blueprint $table) {
            $table->unsignedBigInteger('rx_bps')->nullable()->after('bytes_out');
            $table->unsignedBigInteger('tx_bps')->nullable()->after('rx_bps');
        });
    }

    public function down(): void
    {
        Schema::table('customer_usage_samples', function (Blueprint $table) {
            $table->dropColumn(['rx_bps', 'tx_bps']);
        });
    }
};
