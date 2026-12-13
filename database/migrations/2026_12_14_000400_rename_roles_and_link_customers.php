<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // manager → admin, sub_manager/staff → reseller
        DB::table('users')->where('role', 'manager')->update(['role' => 'admin']);
        DB::table('users')->whereIn('role', ['sub_manager', 'staff'])->update(['role' => 'reseller']);

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->after('role')->constrained('customers')->nullOnDelete();
            $table->string('username')->nullable()->unique()->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_id');
            $table->dropColumn('username');
        });

        DB::table('users')->where('role', 'admin')->update(['role' => 'manager']);
        DB::table('users')->where('role', 'reseller')->update(['role' => 'sub_manager']);
    }
};
