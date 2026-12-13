<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_usage_samples', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('bytes_in')->default(0);
            $table->unsignedBigInteger('bytes_out')->default(0);
            $table->boolean('is_online')->default(false);
            $table->string('session_ip', 45)->nullable();
            $table->timestamp('sampled_at')->useCurrent();
            $table->index(['customer_id', 'sampled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_usage_samples');
    }
};
