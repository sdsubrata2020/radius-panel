<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // manager = main reseller admin, sub_manager = limited to own POPs, staff = collector/support
            $table->string('role', 20)->default('manager')->after('password');
            $table->string('phone', 30)->nullable()->after('role');
            $table->decimal('balance', 14, 2)->default(0)->after('phone');
            $table->decimal('commission_balance', 14, 2)->default(0)->after('balance');
            $table->boolean('is_active')->default(true)->after('commission_balance');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'phone', 'balance', 'commission_balance', 'is_active']);
        });
    }
};
