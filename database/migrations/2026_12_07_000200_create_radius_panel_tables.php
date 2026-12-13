<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pops', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('sub_manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('location')->nullable();
            $table->string('contact', 30)->nullable();
            $table->decimal('balance', 14, 2)->default(0);
            $table->boolean('sms_enabled')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('areas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pop_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->decimal('price', 12, 2)->default(0);
            $table->unsignedInteger('speed_mbps')->nullable();
            $table->boolean('is_sub_package')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('billing_cycles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedSmallInteger('days')->default(30);
            $table->timestamps();
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('cid', 20)->unique();
            $table->string('username')->unique(); // PPPoE user name
            $table->string('pppoe_password');
            $table->foreignId('pop_id')->constrained();
            $table->foreignId('area_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('package_id')->constrained();
            $table->foreignId('billing_cycle_id')->nullable()->constrained()->nullOnDelete();
            // active | disabled | deactive | expired | pending | closed
            $table->string('status', 20)->default('pending')->index();
            $table->date('expire_date')->nullable()->index();
            $table->decimal('bill_amount', 12, 2)->default(0);
            $table->decimal('due_amount', 12, 2)->default(0);
            $table->boolean('is_paid')->default(false);
            $table->boolean('is_static_ip')->default(false);
            $table->string('static_ip', 45)->nullable();
            $table->string('ipv6', 64)->nullable();
            $table->boolean('mac_binding')->default(false);
            $table->string('mac', 32)->nullable();
            $table->string('distribution_point')->nullable();
            $table->string('connection_type', 40)->nullable();
            $table->string('customer_type', 40)->nullable();
            $table->string('router_name')->nullable();

            // basic information
            $table->string('name');
            $table->string('occupation')->nullable();
            $table->string('company_name')->nullable();
            $table->string('designation')->nullable();
            $table->date('dob')->nullable();
            $table->string('father_name')->nullable();
            $table->string('mother_name')->nullable();
            $table->string('national_id', 40)->nullable();
            $table->string('passport_no', 40)->nullable();
            $table->string('contact_no', 30)->index();
            $table->string('other_contact', 30)->nullable();
            $table->string('email')->nullable();

            // address
            $table->string('division')->nullable();
            $table->string('district')->nullable();
            $table->string('upazila')->nullable();
            $table->string('thana')->nullable();
            $table->string('union_area')->nullable();
            $table->string('block_sector')->nullable();
            $table->string('road_village')->nullable();
            $table->string('road_no')->nullable();
            $table->string('building_name')->nullable();
            $table->string('building_no')->nullable();
            $table->string('flat_no')->nullable();
            $table->string('box')->nullable();

            $table->text('remarks')->nullable();
            $table->boolean('is_online')->default(false)->index();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_no', 30)->unique();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pop_id')->constrained();
            $table->decimal('amount', 12, 2);
            $table->string('type', 30)->default('cash'); // cash | bkash | nagad | bank | adjustment
            $table->string('trx_id', 60)->nullable();
            $table->foreignId('collected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('entry_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_otc')->default(false);
            $table->date('paid_on')->index();
            $table->string('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('balance_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pop_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('log_type', 30)->index(); // recharge | commission_transfer | customer_recharge | adjustment
            $table->decimal('amount', 14, 2);
            $table->decimal('balance_after', 14, 2)->default(0);
            $table->string('username')->nullable();
            $table->string('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('payment_issues', function (Blueprint $table) {
            $table->id();
            $table->string('type', 30);
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('transfer_customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('trx_id', 60)->nullable();
            $table->string('trx_type', 30)->nullable();
            $table->unsignedInteger('days')->default(0);
            $table->string('status', 20)->default('open');
            $table->text('description')->nullable();
            $table->text('remarks')->nullable();
            $table->string('attachment')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('customer_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('activity', 60);
            $table->text('remarks')->nullable();
            $table->json('old_data')->nullable();
            $table->json('new_data')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('login_attempts', function (Blueprint $table) {
            $table->id();
            $table->string('username')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('mac', 32)->nullable();
            $table->boolean('success')->default(false);
            $table->string('reason')->nullable();
            $table->timestamps();
        });

        Schema::create('radius_logs', function (Blueprint $table) {
            $table->id();
            $table->string('username')->nullable()->index();
            $table->string('level', 20)->default('info');
            $table->text('message');
            $table->timestamp('logged_at')->useCurrent();
        });

        Schema::create('onus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('olt_name');
            $table->string('olt_address')->nullable();
            $table->string('onu_id', 30)->nullable();
            $table->string('mac', 32)->nullable();
            $table->unsignedSmallInteger('vlan')->nullable();
            $table->string('interface')->nullable();
            $table->decimal('laser_power', 6, 2)->nullable();
            $table->timestamp('polled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('company_name')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('company_email')->nullable();
            $table->string('company_contact', 30)->nullable();
            $table->text('company_location')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach ([
            'settings', 'onus', 'radius_logs', 'login_attempts', 'customer_activities', 'payment_issues',
            'balance_logs', 'payments', 'customers', 'billing_cycles', 'packages', 'areas', 'pops',
        ] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
