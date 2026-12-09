<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->foreignId('order_id')->unique()->constrained('orders')->restrictOnDelete();
            $table->string('courier_name', 30);
            $table->string('tracking_code', 80)->nullable();
            $table->string('delivery_status', 20)->default('in_transit');
            $table->json('courier_response')->nullable();
            $table->timestamp('dispatched_at');
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('returned_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'delivery_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};
