<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cod_settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->foreignId('shipment_id')->unique()->constrained('shipments')->restrictOnDelete();
            $table->decimal('expected_amount', 12, 2);
            $table->decimal('courier_fee', 10, 2)->default(0);
            $table->decimal('received_amount', 12, 2)->default(0);
            $table->string('status', 20)->default('pending');
            $table->date('settled_on')->nullable();
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cod_settlements');
    }
};
