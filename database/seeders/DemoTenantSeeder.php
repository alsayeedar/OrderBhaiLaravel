<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoTenantSeeder extends Seeder
{
    public function run(): void
    {
        $basicPlan = Plan::query()->where('slug', 'basic')->firstOrFail();

        $tenant = Tenant::query()->updateOrCreate(
            ['slug' => 'demo-boutique'],
            [
                'shop_name' => 'Demo Boutique',
                'owner_phone' => '01711000001',
                'address' => 'House 12, Road 4, Dhanmondi, Dhaka',
                'status' => 'active',
            ]
        );

        Subscription::query()->firstOrCreate(
            [
                'tenant_id' => $tenant->id,
                'status' => 'active',
            ],
            [
                'plan_id' => $basicPlan->id,
                'starts_on' => now()->toDateString(),
                'ends_on' => now()->addMonth()->toDateString(),
                'payment_reference' => 'MOCK-DEMO01',
            ]
        );

        $users = [
            ['email' => 'owner@orderbhai.test', 'name' => 'Nadia Rahman', 'role' => UserRole::Owner],
            ['email' => 'manager@orderbhai.test', 'name' => 'Tariq Hasan', 'role' => UserRole::Manager],
            ['email' => 'staff@orderbhai.test', 'name' => 'Mitu Akter', 'role' => UserRole::Staff],
            ['email' => 'packer@orderbhai.test', 'name' => 'Kamal Hossain', 'role' => UserRole::Packer],
        ];

        foreach ($users as $userData) {
            User::query()->updateOrCreate(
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
        }
    }
}
