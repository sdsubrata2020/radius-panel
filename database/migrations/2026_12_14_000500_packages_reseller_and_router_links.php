<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            // Exact PPP profile name on MikroTik (e.g. "Home-10M"). Blank = auto "pkg-<slug>".
            $table->string('mikrotik_profile')->nullable()->after('speed_mbps');
            // Which reseller this package belongs to. Null = shared / all resellers may use it.
            $table->foreignId('reseller_id')->nullable()->after('mikrotik_profile')->constrained('users')->nullOnDelete();
            // Preferred router where this profile is / will be created.
            $table->foreignId('router_id')->nullable()->after('reseller_id')->constrained('routers')->nullOnDelete();
        });

        // Resellers ↔ MikroTik routers they are allowed to use for their customers.
        Schema::create('reseller_router', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('router_id')->constrained('routers')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'router_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reseller_router');
        Schema::table('packages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('router_id');
            $table->dropConstrainedForeignId('reseller_id');
            $table->dropColumn('mikrotik_profile');
        });
    }
};
