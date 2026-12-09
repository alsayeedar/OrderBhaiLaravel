<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Services\OrderService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SecondTenantSeeder extends Seeder
{
    public function run(): void
    {
        $basicPlan = Plan::query()->where('slug', 'basic')->firstOrFail();

        $tenant = Tenant::query()->updateOrCreate(
            ['slug' => 'sadia-crafts'],
            [
                'shop_name' => 'Sadia Crafts',
                'owner_phone' => '01811000002',
                'address' => 'Section 10, Mirpur, Dhaka',
                'status' => 'active',
            ]
        );

        Subscription::withoutGlobalScopes()->firstOrCreate(
            [
                'tenant_id' => $tenant->id,
                'status' => 'active',
            ],
            [
                'plan_id' => $basicPlan->id,
                'starts_on' => now('Asia/Dhaka')->toDateString(),
                'ends_on' => now('Asia/Dhaka')->addMonth()->toDateString(),
                'payment_reference' => 'MOCK-DEMO02',
            ]
        );

        $users = [
            ['email' => 'sadia@orderbhai.test', 'name' => 'Sadia Islam', 'role' => UserRole::Owner],
            ['email' => 'sadia-staff@orderbhai.test', 'name' => 'Rafiqul Islam', 'role' => UserRole::Staff],
        ];

        $owner = null;
        foreach ($users as $userData) {
            $user = User::query()->updateOrCreate(
                ['email' => $userData['email']],
                [
                    'tenant_id' => $tenant->id,
                    'name' => $userData['name'],
                    'password' => Hash::make('password'),
                    'role' => $userData['role'],
                    'is_super_admin' => false,
                    'email_verified_at' => now(),
                ]
            );
            if ($userData['role'] === UserRole::Owner) {
                $owner = $user;
            }
        }

        $context = app(TenantContext::class);
        $context->set($tenant->id);

        try {
            $productA = Product::query()->firstOrCreate(
                ['tenant_id' => $tenant->id, 'sku' => 'SC-POT-01'],
                ['name' => 'Clay Terracotta Vase', 'price' => 750, 'stock_qty' => 20, 'low_stock_threshold' => 5, 'is_active' => true]
            );
            $productB = Product::query()->firstOrCreate(
                ['tenant_id' => $tenant->id, 'sku' => 'SC-BMB-01'],
                ['name' => 'Bamboo Lamp Shade', 'price' => 1400, 'stock_qty' => 12, 'low_stock_threshold' => 4, 'is_active' => true]
            );

            if ($tenant->orders()->count() === 0 && $owner !== null) {
                $orderService = app(OrderService::class);
                $order = $orderService->create($tenant, $owner, [
                    'customer_phone' => '01722000201',
                    'customer_name' => 'Nabil Hasan',
                    'customer_address' => 'House 7, Road 2, Banani, Dhaka',
                    'items' => [
                        ['product_id' => $productA->id, 'quantity' => 2],
                    ],
                    'delivery_charge' => 100,
                    'discount' => 0,
                    'advance_paid' => 0,
                ]);
                $order = $orderService->transition($order, OrderStatus::Confirmed, $owner, 'Order confirmed');
                $orderService->dispatch($order, $owner, 'mock');
            }
        } finally {
            $context->clear();
        }
    }
}
