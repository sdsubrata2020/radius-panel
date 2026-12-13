<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zones', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('pop_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('router_id')->nullable()->constrained('routers')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('sub_zones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('zone_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('event_logs', function (Blueprint $table) {
            $table->id();
            $table->string('type', 40)->index();
            $table->string('message');
            $table->json('meta')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('routers', function (Blueprint $table) {
            $table->string('device_type', 20)->default('mikrotik')->after('name');
            $table->foreignId('zone_id')->nullable()->after('pop_id')->constrained('zones')->nullOnDelete();
            $table->decimal('latitude', 10, 7)->nullable()->after('last_status');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
        });

        Schema::table('settings', function (Blueprint $table) {
            $table->string('operation_mode', 20)->default('mikrotik')->after('company_location');
            $table->string('currency_symbol', 10)->default('BDT')->after('operation_mode');
            $table->decimal('vat_percent', 5, 2)->default(0)->after('currency_symbol');
            $table->string('theme_accent', 20)->nullable()->after('vat_percent');
            $table->string('support_hours')->nullable()->after('theme_accent');
            $table->string('website')->nullable()->after('support_hours');
            $table->string('smtp_host')->nullable();
            $table->unsignedSmallInteger('smtp_port')->nullable();
            $table->string('smtp_username')->nullable();
            $table->text('smtp_password')->nullable();
            $table->string('smtp_encryption', 10)->nullable();
            $table->string('smtp_from_address')->nullable();
            $table->boolean('auto_suspend_on_due')->default(true);
            $table->boolean('auto_enable_on_payment')->default(true);
            $table->unsignedSmallInteger('grace_days')->default(0);
            $table->unsignedSmallInteger('reminder_days_before')->default(3);
            $table->string('ai_provider', 30)->nullable();
            $table->text('ai_api_key')->nullable();
            $table->boolean('ai_enabled')->default(false);
            $table->string('telegram_bot_token')->nullable();
            $table->string('telegram_operator_chat_id')->nullable();
            $table->boolean('telegram_enabled')->default(false);
            $table->string('sms_gateway_url')->nullable();
            $table->string('sms_api_key')->nullable();
            $table->string('sms_sender')->nullable();
            $table->boolean('sms_enabled')->default(false);
            $table->string('app_connect_code', 12)->nullable();
            $table->unsignedInteger('capacity_routers')->nullable();
            $table->unsignedInteger('capacity_users')->nullable();
            $table->string('subscription_plan')->nullable();
            $table->date('subscription_renews_on')->nullable();
        });

        Schema::table('pops', function (Blueprint $table) {
            $table->foreignId('zone_id')->nullable()->after('id')->constrained('zones')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pops', function (Blueprint $table) {
            $table->dropConstrainedForeignId('zone_id');
        });
        Schema::table('routers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('zone_id');
            $table->dropColumn(['device_type', 'latitude', 'longitude']);
        });
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn([
                'operation_mode', 'currency_symbol', 'vat_percent', 'theme_accent', 'support_hours', 'website',
                'smtp_host', 'smtp_port', 'smtp_username', 'smtp_password', 'smtp_encryption', 'smtp_from_address',
                'auto_suspend_on_due', 'auto_enable_on_payment', 'grace_days', 'reminder_days_before',
                'ai_provider', 'ai_api_key', 'ai_enabled', 'telegram_bot_token', 'telegram_operator_chat_id',
                'telegram_enabled', 'sms_gateway_url', 'sms_api_key', 'sms_sender', 'sms_enabled',
                'app_connect_code', 'capacity_routers', 'capacity_users', 'subscription_plan', 'subscription_renews_on',
            ]);
        });
        Schema::dropIfExists('event_logs');
        Schema::dropIfExists('sub_zones');
        Schema::dropIfExists('zones');
    }
};
