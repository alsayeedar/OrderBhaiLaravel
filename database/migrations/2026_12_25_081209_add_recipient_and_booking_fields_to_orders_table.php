<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('recipient_name', 120)->nullable();
            $table->string('recipient_phone', 20)->nullable();
            $table->text('recipient_address')->nullable();
            $table->uuid('booking_token')->nullable();
            $table->string('booking_courier', 32)->nullable();
            $table->timestamp('booking_started_at')->nullable();
        });

        $customer = DB::table('customers')
            ->whereColumn('customers.id', 'orders.customer_id')
            ->whereColumn('customers.tenant_id', 'orders.tenant_id');

        DB::table('orders')->whereNull('recipient_phone')->update([
            'recipient_name' => (clone $customer)->select('name'),
            'recipient_phone' => (clone $customer)->select('phone'),
            'recipient_address' => (clone $customer)->select('address'),
        ]);
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn([
                'recipient_name', 'recipient_phone', 'recipient_address',
                'booking_token', 'booking_courier', 'booking_started_at',
            ]);
        });
    }
};
