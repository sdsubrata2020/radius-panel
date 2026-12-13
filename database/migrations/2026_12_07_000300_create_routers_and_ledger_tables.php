<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // MikroTik routers (RouterOS API). pop_id = null means "default router for every POP".
        Schema::create('routers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('pop_id')->nullable()->constrained()->nullOnDelete();
            $table->string('host');
            $table->unsignedSmallInteger('port')->default(8728);
            $table->string('username');
            $table->text('password'); // stored encrypted (see Router model cast)
            $table->boolean('use_ssl')->default(false);
            $table->string('expired_profile')->nullable(); // optional PPP profile for expired users
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_checked_at')->nullable();
            $table->string('last_status')->nullable();
            $table->timestamps();
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->foreignId('router_id')->nullable()->after('router_name')->constrained('routers')->nullOnDelete();
            $table->timestamp('synced_at')->nullable()->after('last_seen_at');
            $table->string('sync_error')->nullable()->after('synced_at');
        });

        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10)->index(); // income | expense
            $table->string('category')->nullable();
            $table->decimal('amount', 14, 2);
            $table->date('entry_date')->index();
            $table->string('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_entries');
        Schema::table('customers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('router_id');
            $table->dropColumn(['synced_at', 'sync_error']);
        });
        Schema::dropIfExists('routers');
    }
};
