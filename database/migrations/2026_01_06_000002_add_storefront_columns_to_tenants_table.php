<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->boolean('storefront_enabled')->default(false)->after('status');
            $table->string('storefront_tagline', 160)->nullable()->after('storefront_enabled');
            $table->decimal('storefront_delivery_inside_dhaka', 10, 2)->default(60.00)->after('storefront_tagline');
            $table->decimal('storefront_delivery_outside_dhaka', 10, 2)->default(120.00)->after('storefront_delivery_inside_dhaka');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn([
                'storefront_enabled',
                'storefront_tagline',
                'storefront_delivery_inside_dhaka',
                'storefront_delivery_outside_dhaka',
            ]);
        });
    }
};
