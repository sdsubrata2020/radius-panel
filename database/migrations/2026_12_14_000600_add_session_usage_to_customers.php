<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->unsignedBigInteger('session_bytes_in')->nullable()->after('last_seen_at');
            $table->unsignedBigInteger('session_bytes_out')->nullable()->after('session_bytes_in');
            $table->string('session_uptime', 40)->nullable()->after('session_bytes_out');
            $table->string('session_ip', 45)->nullable()->after('session_uptime');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['session_bytes_in', 'session_bytes_out', 'session_uptime', 'session_ip']);
        });
    }
};
