<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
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

        Subscription::query()->firstOrCreate(
            [
                'tenant_id' => $tenant->id,
                'status' => 'active',
            ],
            [
                'plan_id' => $basicPlan->id,
                'starts_on' => now()->toDateString(),
                'ends_on' => now()->addMonth()->toDateString(),
                'payment_reference' => 'MOCK-DEMO02',
            ]
        );

        $users = [
            ['email' => 'sadia@orderbhai.test', 'name' => 'Sadia Islam', 'role' => UserRole::Owner],
            ['email' => 'sadia-staff@orderbhai.test', 'name' => 'Rafiqul Islam', 'role' => UserRole::Staff],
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
