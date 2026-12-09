<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Services\CodSettlementService;
use App\Services\OrderService;
use App\Services\Tenancy\TenantContext;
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
                'storefront_enabled' => true,
                'storefront_tagline' => 'Curated everyday apparel & handcrafted boutique pieces from Dhaka.',
                'storefront_delivery_inside_dhaka' => 60.00,
                'storefront_delivery_outside_dhaka' => 120.00,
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
                'payment_reference' => 'MOCK-DEMO01',
            ]
        );

        $users = [
            ['email' => 'owner@orderbhai.test', 'name' => 'Nadia Rahman', 'role' => UserRole::Owner],
            ['email' => 'manager@orderbhai.test', 'name' => 'Tariq Hasan', 'role' => UserRole::Manager],
            ['email' => 'staff@orderbhai.test', 'name' => 'Mitu Akter', 'role' => UserRole::Staff],
            ['email' => 'packer@orderbhai.test', 'name' => 'Kamal Hossain', 'role' => UserRole::Packer],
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
            $products = $this->seedProducts($tenant);
            $customers = $this->seedCustomers($tenant);

            if ($tenant->orders()->count() === 0 && $owner !== null) {
                $this->seedOrders($tenant, $owner, $products, $customers);
            }
        } finally {
            $context->clear();
        }
    }

    /**
     * @return list<Product>
     */
    private function seedProducts(Tenant $tenant): array
    {
        $catalog = [
            ['sku' => 'DB-KRT-01', 'name' => 'Cotton Kurti Red', 'price' => 1200, 'stock_qty' => 18, 'low_stock_threshold' => 5],
            ['sku' => 'DB-KRT-02', 'name' => 'Cotton Kurti Olive', 'price' => 1250, 'stock_qty' => 4, 'low_stock_threshold' => 5],
            ['sku' => 'DB-SAR-01', 'name' => 'Jamdani Saree Classic', 'price' => 4800, 'stock_qty' => 7, 'low_stock_threshold' => 3],
            ['sku' => 'DB-SAR-02', 'name' => 'Tangail Tant Saree', 'price' => 1850, 'stock_qty' => 14, 'low_stock_threshold' => 5],
            ['sku' => 'DB-PNJ-01', 'name' => 'Linen Panjabi White', 'price' => 1650, 'stock_qty' => 22, 'low_stock_threshold' => 5],
            ['sku' => 'DB-PNJ-02', 'name' => 'Embroidery Panjabi Black', 'price' => 2200, 'stock_qty' => 2, 'low_stock_threshold' => 5],
            ['sku' => 'DB-THP-01', 'name' => 'Block Print Three Piece', 'price' => 1950, 'stock_qty' => 15, 'low_stock_threshold' => 5],
            ['sku' => 'DB-THP-02', 'name' => 'Muslin Three Piece', 'price' => 3400, 'stock_qty' => 9, 'low_stock_threshold' => 4],
            ['sku' => 'DB-SHW-01', 'name' => 'Georgette Hijab Set', 'price' => 650, 'stock_qty' => 30, 'low_stock_threshold' => 8],
            ['sku' => 'DB-SHW-02', 'name' => 'Kashmiri Wool Shawl', 'price' => 2100, 'stock_qty' => 3, 'low_stock_threshold' => 5],
            ['sku' => 'DB-BAG-01', 'name' => 'Jute Tote Bag', 'price' => 550, 'stock_qty' => 25, 'low_stock_threshold' => 6],
            ['sku' => 'DB-BAG-02', 'name' => 'Leather Crossbody Bag', 'price' => 1750, 'stock_qty' => 11, 'low_stock_threshold' => 4],
            ['sku' => 'DB-JWL-01', 'name' => 'Oxidized Jhumka Pair', 'price' => 350, 'stock_qty' => 40, 'low_stock_threshold' => 10],
            ['sku' => 'DB-JWL-02', 'name' => 'Pearl Choker Set', 'price' => 890, 'stock_qty' => 1, 'low_stock_threshold' => 5],
            ['sku' => 'DB-FTW-01', 'name' => 'Handcrafted Kolhapuri Sandal', 'price' => 1100, 'stock_qty' => 16, 'low_stock_threshold' => 5],
        ];

        $models = [];
        foreach ($catalog as $row) {
            $models[] = Product::query()->firstOrCreate(
                ['tenant_id' => $tenant->id, 'sku' => $row['sku']],
                array_merge($row, ['is_active' => true])
            );
        }

        return $models;
    }

    /**
     * @return list<Customer>
     */
    private function seedCustomers(Tenant $tenant): array
    {
        $list = [
            ['name' => 'Rahima Akter', 'phone' => '01712000101', 'address' => 'House 14, Road 6, Mirpur 10, Dhaka', 'returned_count' => 0],
            ['name' => 'Farhana Yasmin', 'phone' => '01712000102', 'address' => 'Flat 4B, Road 9, Dhanmondi, Dhaka', 'returned_count' => 2],
            ['name' => 'Sumaiya Islam', 'phone' => '01812000103', 'address' => 'Sector 7, Road 12, Uttara, Dhaka', 'returned_count' => 0],
            ['name' => 'Nusrat Jahan', 'phone' => '01912000104', 'address' => 'Block C, Banasree, Rampura, Dhaka', 'returned_count' => 3],
            ['name' => 'Tasnim Tabassum', 'phone' => '01612000105', 'address' => 'Agrabad Commercial Area, Chattogram', 'returned_count' => 0],
            ['name' => 'Mahmudul Hasan', 'phone' => '01713000106', 'address' => 'Zindabazar Main Road, Sylhet', 'returned_count' => 0],
            ['name' => 'Sadia Afrin', 'phone' => '01813000107', 'address' => 'Kazla, Motihar, Rajshahi', 'returned_count' => 1],
            ['name' => 'Rubaiya Chowdhury', 'phone' => '01513000108', 'address' => 'Banani DOHS, Road 4, Dhaka', 'returned_count' => 0],
            ['name' => 'Tanvir Ahmed', 'phone' => '01714000109', 'address' => 'Chashara, Narayanganj Sadar', 'returned_count' => 0],
            ['name' => 'Maliha Rahman', 'phone' => '01914000110', 'address' => 'Shibbari More, Khulna', 'returned_count' => 0],
            ['name' => 'Jannatul Ferdous', 'phone' => '01715000111', 'address' => 'Bashundhara R/A, Block D, Dhaka', 'returned_count' => 0],
            ['name' => 'Fariha Hossain', 'phone' => '01815000112', 'address' => 'Mohammadpur Tajmahal Road, Dhaka', 'returned_count' => 1],
            ['name' => 'Mehedi Hasan', 'phone' => '01716000113', 'address' => 'Kandirpar, Cumilla', 'returned_count' => 0],
            ['name' => 'Sharmin Sultana', 'phone' => '01616000114', 'address' => 'Savar Bazar Road, Dhaka', 'returned_count' => 0],
            ['name' => 'Lamia Karim', 'phone' => '01717000115', 'address' => 'GEC Circle, Nasirabad, Chattogram', 'returned_count' => 0],
            ['name' => 'Ariful Islam', 'phone' => '01817000116', 'address' => 'Bogura Satmatha, Bogura', 'returned_count' => 0],
            ['name' => 'Samira Zaman', 'phone' => '01917000117', 'address' => 'Niketon, Gulshan 1, Dhaka', 'returned_count' => 0],
            ['name' => 'Rasheda Begum', 'phone' => '01718000118', 'address' => 'Jatrabari North, Dhaka', 'returned_count' => 0],
            ['name' => 'Sabina Yasmin', 'phone' => '01518000119', 'address' => 'Barishal Sadar Road, Barishal', 'returned_count' => 0],
            ['name' => 'Nafisa Kabir', 'phone' => '01719000120', 'address' => 'Wari Ranken Street, Dhaka', 'returned_count' => 0],
        ];

        $models = [];
        foreach ($list as $row) {
            $models[] = Customer::query()->firstOrCreate(
                ['tenant_id' => $tenant->id, 'phone' => $row['phone']],
                $row
            );
        }

        return $models;
    }

    /**
     * @param  list<Product>  $products
     * @param  list<Customer>  $customers
     */
    private function seedOrders(Tenant $tenant, User $actor, array $products, array $customers): void
    {
        $orderService = app(OrderService::class);
        $codService = app(CodSettlementService::class);

        $specs = [
            ['customer' => $customers[0], 'items' => [[0, 2]], 'delivery' => 100, 'discount' => 0, 'advance' => 0, 'status' => OrderStatus::Pending, 'days_ago' => 0],
            ['customer' => $customers[1], 'items' => [[2, 1]], 'delivery' => 120, 'discount' => 0, 'advance' => 500, 'status' => OrderStatus::Pending, 'days_ago' => 0],
            ['customer' => $customers[2], 'items' => [[6, 1], [8, 2]], 'delivery' => 80, 'discount' => 100, 'advance' => 0, 'status' => OrderStatus::Pending, 'days_ago' => 1],
            ['customer' => $customers[3], 'items' => [[3, 1]], 'delivery' => 100, 'discount' => 0, 'advance' => 0, 'status' => OrderStatus::Pending, 'days_ago' => 2],
            ['customer' => $customers[4], 'items' => [[4, 2]], 'delivery' => 130, 'discount' => 0, 'advance' => 0, 'status' => OrderStatus::Confirmed, 'days_ago' => 1],
            ['customer' => $customers[5], 'items' => [[7, 1], [12, 2]], 'delivery' => 120, 'discount' => 150, 'advance' => 1000, 'status' => OrderStatus::Confirmed, 'days_ago' => 2],
            ['customer' => $customers[6], 'items' => [[10, 2], [11, 1]], 'delivery' => 100, 'discount' => 0, 'advance' => 0, 'status' => OrderStatus::Confirmed, 'days_ago' => 3],
            ['customer' => $customers[7], 'items' => [[14, 1]], 'delivery' => 80, 'discount' => 0, 'advance' => 1180, 'status' => OrderStatus::Confirmed, 'days_ago' => 4],
            ['customer' => $customers[8], 'items' => [[0, 1], [8, 1]], 'delivery' => 100, 'discount' => 0, 'advance' => 0, 'status' => OrderStatus::Cancelled, 'confirm_first' => true, 'days_ago' => 5],
            ['customer' => $customers[9], 'items' => [[12, 3]], 'delivery' => 120, 'discount' => 50, 'advance' => 0, 'status' => OrderStatus::Cancelled, 'confirm_first' => false, 'days_ago' => 6],
            ['customer' => $customers[10], 'items' => [[0, 1], [10, 1]], 'delivery' => 100, 'discount' => 0, 'advance' => 0, 'status' => OrderStatus::Shipped, 'days_ago' => 2],
            ['customer' => $customers[11], 'items' => [[4, 1]], 'delivery' => 100, 'discount' => 0, 'advance' => 500, 'status' => OrderStatus::Shipped, 'days_ago' => 3],
            ['customer' => $customers[12], 'items' => [[6, 1]], 'delivery' => 120, 'discount' => 0, 'advance' => 0, 'status' => OrderStatus::Delivered, 'settlement' => 'pending_aged', 'days_ago' => 12],
            ['customer' => $customers[13], 'items' => [[8, 2]], 'delivery' => 80, 'discount' => 0, 'advance' => 0, 'status' => OrderStatus::Delivered, 'settlement' => 'pending', 'days_ago' => 3],
            ['customer' => $customers[15], 'items' => [[3, 1], [12, 1]], 'delivery' => 100, 'discount' => 0, 'advance' => 0, 'status' => OrderStatus::Delivered, 'settlement' => 'settled', 'days_ago' => 5],
            ['customer' => $customers[16], 'items' => [[11, 1]], 'delivery' => 100, 'discount' => 50, 'advance' => 0, 'status' => OrderStatus::Delivered, 'settlement' => 'short', 'days_ago' => 7],
            ['customer' => $customers[17], 'items' => [[0, 2]], 'delivery' => 100, 'discount' => 0, 'advance' => 0, 'status' => OrderStatus::Delivered, 'settlement' => 'settled', 'days_ago' => 9],
            ['customer' => $customers[14], 'items' => [[12, 2]], 'delivery' => 100, 'discount' => 0, 'advance' => 0, 'status' => OrderStatus::Returned, 'days_ago' => 8],
        ];

        foreach ($specs as $spec) {
            $daysAgo = $spec['days_ago'] ?? 0;
            $timestamp = now('Asia/Dhaka')->subDays($daysAgo);

            $order = $orderService->create($tenant, $actor, [
                'customer_phone' => $spec['customer']->phone,
                'customer_name' => $spec['customer']->name,
                'customer_address' => $spec['customer']->address,
                'items' => array_map(fn ($pair) => [
                    'product_id' => $products[$pair[0]]->id,
                    'quantity' => $pair[1],
                ], $spec['items']),
                'delivery_charge' => $spec['delivery'],
                'discount' => $spec['discount'],
                'advance_paid' => $spec['advance'],
                'notes' => null,
            ]);

            if ($spec['status'] === OrderStatus::Confirmed) {
                $order = $orderService->transition($order, OrderStatus::Confirmed, $actor, 'Order confirmed');
            } elseif ($spec['status'] === OrderStatus::Cancelled) {
                if ($spec['confirm_first'] ?? false) {
                    $order = $orderService->transition($order, OrderStatus::Confirmed, $actor, 'Order confirmed');
                }
                $order = $orderService->transition($order, OrderStatus::Cancelled, $actor, 'Customer requested cancellation');
            } elseif (in_array($spec['status'], [OrderStatus::Shipped, OrderStatus::Delivered, OrderStatus::Returned], true)) {
                $order = $orderService->transition($order, OrderStatus::Confirmed, $actor, 'Order confirmed');
                $order = $orderService->dispatch($order, $actor, 'mock');

                if ($spec['status'] === OrderStatus::Delivered) {
                    $order = $orderService->transition($order, OrderStatus::Delivered, null, 'Delivered via mock');
                    $settlement = $order->shipment?->codSettlement;

                    if ($settlement) {
                        $settlementType = $spec['settlement'] ?? 'pending';
                        if ($settlementType === 'settled') {
                            $fee = 80;
                            $expected = (float) $settlement->expected_amount;
                            $codService->recordPayment($settlement, [
                                'courier_fee' => $fee,
                                'received_amount' => max(0, $expected - $fee),
                                'settled_on' => $timestamp->toDateString(),
                                'note' => 'Settled via bKash merchant',
                            ]);
                        } elseif ($settlementType === 'short') {
                            $fee = 80;
                            $expected = (float) $settlement->expected_amount;
                            $codService->recordPayment($settlement, [
                                'courier_fee' => $fee,
                                'received_amount' => max(0, $expected - $fee - 150),
                                'settled_on' => $timestamp->toDateString(),
                                'note' => 'Weight adjustment deducted by courier',
                            ]);
                        } elseif ($settlementType === 'pending_aged') {
                            $settlement->timestamps = false;
                            $settlement->created_at = now('Asia/Dhaka')->subDays(10);
                            $settlement->updated_at = now('Asia/Dhaka')->subDays(10);
                            $settlement->save();
                        }
                    }
                } elseif ($spec['status'] === OrderStatus::Returned) {
                    $order = $orderService->transition($order, OrderStatus::Returned, null, 'Returned via mock', true);
                }
            }

            if ($daysAgo > 0) {
                $order->timestamps = false;
                $order->created_at = $timestamp;
                if ($order->delivered_at) {
                    $order->delivered_at = $timestamp;
                }
                if ($order->returned_at) {
                    $order->returned_at = $timestamp;
                }
                $order->save();
            }
        }
    }
}
