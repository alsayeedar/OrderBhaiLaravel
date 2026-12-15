<?php

namespace App\Services;

use App\Enums\CourierStatus;
use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\Shipment;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Courier\CourierManager;
use App\Support\Phone;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class OrderService
{
    public function __construct(
        private readonly StockService $stockService,
        private readonly PlanLimiter $planLimiter,
        private readonly CourierManager $courierManager,
        private readonly CodSettlementService $codSettlementService,
    ) {}

    public function create(Tenant $tenant, ?User $actor, array $data, string $source = 'staff'): Order
    {
        if (! $this->planLimiter->canCreateOrder($tenant)) {
            $planName = $tenant->currentPlan()?->name ?? 'Free';
            $limit = $this->planLimiter->orderLimit($tenant) ?? 0;

            throw ValidationException::withMessages([
                'plan_limit' => "Your {$planName} plan limit of {$limit} orders this month is reached. Upgrade your plan to create more orders.",
            ]);
        }

        return DB::transaction(function () use ($tenant, $actor, $data, $source) {
            $lockedTenant = Tenant::query()->whereKey($tenant->id)->lockForUpdate()->firstOrFail();

            $customer = $this->resolveCustomer($lockedTenant, $data);
            $totals = $this->prepareItemsAndTotals($lockedTenant, $data, $source === 'storefront');

            $orderNumber = 'OB-'.str_pad((string) $lockedTenant->next_order_number, 6, '0', STR_PAD_LEFT);
            $lockedTenant->increment('next_order_number');

            $order = Order::query()->create([
                'tenant_id' => $lockedTenant->id,
                'order_number' => $orderNumber,
                'customer_id' => $customer->id,
                'created_by' => $actor?->id,
                'status' => OrderStatus::Pending,
                'source' => $source,
                'subtotal' => $totals['subtotal'],
                'delivery_charge' => $totals['delivery_charge'],
                'discount' => $totals['discount'],
                'total_amount' => $totals['total_amount'],
                'advance_paid' => $totals['advance_paid'],
                'cod_amount' => $totals['cod_amount'],
                'notes' => $data['notes'] ?? null,
            ]);

            $this->syncItems($order, $totals['items']);

            OrderStatusHistory::query()->create([
                'tenant_id' => $lockedTenant->id,
                'order_id' => $order->id,
                'from_status' => null,
                'to_status' => OrderStatus::Pending->value,
                'changed_by' => $actor?->id,
                'note' => $source === 'storefront' ? 'Order placed from public storefront' : 'Order created',
                'created_at' => now(),
            ]);

            return $order->load(['customer', 'items']);
        });
    }

    public function updatePending(Order $order, array $data): Order
    {
        return DB::transaction(function () use ($order, $data) {
            $lockedOrder = Order::withoutGlobalScopes()
                ->where('tenant_id', $order->tenant_id)
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->status !== OrderStatus::Pending) {
                throw ValidationException::withMessages([
                    'status' => 'Only pending orders can be edited.',
                ]);
            }

            $tenant = Tenant::query()->findOrFail($lockedOrder->tenant_id);
            $customer = $this->resolveCustomer($tenant, $data);
            $totals = $this->prepareItemsAndTotals($tenant, $data);

            $lockedOrder->update([
                'customer_id' => $customer->id,
                'subtotal' => $totals['subtotal'],
                'delivery_charge' => $totals['delivery_charge'],
                'discount' => $totals['discount'],
                'total_amount' => $totals['total_amount'],
                'advance_paid' => $totals['advance_paid'],
                'cod_amount' => $totals['cod_amount'],
                'notes' => $data['notes'] ?? null,
            ]);

            $lockedOrder->items()->delete();
            $this->syncItems($lockedOrder, $totals['items']);

            return $lockedOrder->fresh(['customer', 'items']);
        });
    }

    public function dispatch(Order $order, User $actor, ?string $courierName = null, array $parcel = []): Order
    {
        $tenant = Tenant::query()->findOrFail($order->tenant_id);

        if (! $this->planLimiter->hasFeature($tenant, 'courier')) {
            throw ValidationException::withMessages([
                'courier' => 'Courier dispatch is available on Basic and Pro plans. Upgrade your plan to dispatch orders.',
            ]);
        }

        if ($order->status !== OrderStatus::Confirmed) {
            throw ValidationException::withMessages([
                'courier' => 'Only confirmed orders can be sent to a courier.',
            ]);
        }

        if ($order->shipment()->exists()) {
            throw ValidationException::withMessages([
                'courier' => 'A shipment already exists for this order.',
            ]);
        }

        $chosenCourier = $courierName ?: $this->courierManager->defaultCourierFor($tenant);

        return DB::transaction(function () use ($order, $actor, $tenant, $chosenCourier, $parcel) {
            $lockedOrder = Order::withoutGlobalScopes()
                ->where('tenant_id', $order->tenant_id)
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->status !== OrderStatus::Confirmed || $lockedOrder->shipment()->exists()) {
                throw ValidationException::withMessages([
                    'courier' => 'Order can no longer be dispatched.',
                ]);
            }

            // Serialize booking with cancellation and duplicate dispatch requests.
            try {
                $driver = $this->courierManager->driver($tenant, $chosenCourier, $parcel);
                $result = $driver->createShipment($lockedOrder->loadMissing(['customer', 'items']));
            } catch (Throwable) {
                throw ValidationException::withMessages([
                    'courier' => $chosenCourier !== 'mock'
                        ? 'Courier booking not confirmed. Check your courier portal before retrying, then verify the recipient and courier settings.'
                        : 'Courier dispatch failed.',
                ]);
            }

            Shipment::query()->create([
                'tenant_id' => $lockedOrder->tenant_id,
                'order_id' => $lockedOrder->id,
                'courier_name' => $driver->name(),
                'tracking_code' => $result->trackingCode,
                'delivery_status' => CourierStatus::InTransit,
                'courier_response' => $result->raw,
                'dispatched_at' => now(),
            ]);

            return $this->transition(
                $lockedOrder,
                OrderStatus::Shipped,
                $actor,
                "Dispatched via {$driver->name()} ({$result->trackingCode})",
            );
        });
    }

    public function transition(
        Order $order,
        OrderStatus $to,
        ?User $actor = null,
        ?string $note = null,
        bool $restockOnReturn = true,
    ): Order {
        return DB::transaction(function () use ($order, $to, $actor, $note, $restockOnReturn) {
            $lockedOrder = Order::withoutGlobalScopes()
                ->where('tenant_id', $order->tenant_id)
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            $from = $lockedOrder->status;

            if (! $from->canTransitionTo($to)) {
                throw ValidationException::withMessages([
                    'status' => "Cannot change order status from {$from->label()} to {$to->label()}.",
                ]);
            }

            if ($from === OrderStatus::Pending && $to === OrderStatus::Confirmed) {
                $this->stockService->checkAndDeduct($lockedOrder);
            } elseif ($from === OrderStatus::Confirmed && $to === OrderStatus::Cancelled) {
                $this->stockService->restore($lockedOrder);
            } elseif ($from === OrderStatus::Shipped && $to === OrderStatus::Delivered) {
                $shipment = $lockedOrder->shipment()->first();
                if ($shipment) {
                    $shipment->update([
                        'delivery_status' => CourierStatus::Delivered,
                        'delivered_at' => $shipment->delivered_at ?? now(),
                        'last_synced_at' => now(),
                    ]);
                }

                $this->codSettlementService->createForDeliveredOrder($lockedOrder);
            } elseif ($from === OrderStatus::Shipped && $to === OrderStatus::Returned) {
                $lockedOrder->customer()->increment('returned_count');

                if ($restockOnReturn) {
                    $this->stockService->restore($lockedOrder);
                }

                $shipment = $lockedOrder->shipment()->first();
                if ($shipment) {
                    $shipment->update([
                        'delivery_status' => CourierStatus::Returned,
                        'returned_at' => $shipment->returned_at ?? now(),
                        'last_synced_at' => now(),
                    ]);
                }
            }

            $timestampColumn = match ($to) {
                OrderStatus::Confirmed => 'confirmed_at',
                OrderStatus::Shipped => 'shipped_at',
                OrderStatus::Delivered => 'delivered_at',
                OrderStatus::Returned => 'returned_at',
                OrderStatus::Cancelled => 'cancelled_at',
                default => null,
            };

            $updates = ['status' => $to];
            if ($timestampColumn !== null) {
                $updates[$timestampColumn] = now();
            }

            $lockedOrder->update($updates);

            OrderStatusHistory::query()->create([
                'tenant_id' => $lockedOrder->tenant_id,
                'order_id' => $lockedOrder->id,
                'from_status' => $from->value,
                'to_status' => $to->value,
                'changed_by' => $actor?->id,
                'note' => $note,
                'created_at' => now(),
            ]);

            return $lockedOrder->fresh(['customer', 'items', 'statusHistories', 'shipment']);
        });
    }

    public function markPacked(Order $order): Order
    {
        return DB::transaction(function () use ($order) {
            $lockedOrder = Order::withoutGlobalScopes()
                ->where('tenant_id', $order->tenant_id)
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->status !== OrderStatus::Confirmed) {
                throw ValidationException::withMessages([
                    'status' => 'Only confirmed orders can be marked as packed.',
                ]);
            }

            if ($lockedOrder->packed_at === null) {
                $lockedOrder->update(['packed_at' => now()]);
            }

            return $lockedOrder->fresh();
        });
    }

    private function resolveCustomer(Tenant $tenant, array $data): Customer
    {
        $phone = Phone::normalize($data['customer_phone']);

        $customer = Customer::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('phone', $phone)
            ->first();

        if ($customer) {
            $dirty = [];

            if ($customer->name !== $data['customer_name']) {
                $dirty['name'] = $data['customer_name'];
            }
            if ($customer->address !== $data['customer_address']) {
                $dirty['address'] = $data['customer_address'];
            }

            if ($dirty !== []) {
                $customer->update($dirty);
            }

            return $customer;
        }

        return Customer::query()->create([
            'tenant_id' => $tenant->id,
            'name' => $data['customer_name'],
            'phone' => $phone,
            'address' => $data['customer_address'],
            'returned_count' => 0,
        ]);
    }

    /**
     * @return array{
     *     items: list<array{product_id: int, product_name: string, quantity: int, unit_price: string}>,
     *     subtotal: string,
     *     delivery_charge: string,
     *     discount: string,
     *     total_amount: string,
     *     advance_paid: string,
     *     cod_amount: string
     * }
     */
    private function prepareItemsAndTotals(Tenant $tenant, array $data, bool $requireActiveInStock = false): array
    {
        $rawItems = $data['items'] ?? [];
        $productIds = array_unique(array_map(fn ($row) => (int) $row['product_id'], $rawItems));

        $products = Product::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->whereIn('id', $productIds)
            ->get()
            ->keyBy('id');

        $preparedItems = [];
        $subtotalCents = 0;

        foreach ($rawItems as $index => $row) {
            $productId = (int) $row['product_id'];
            $quantity = (int) $row['quantity'];
            $product = $products->get($productId);

            if (! $product) {
                throw ValidationException::withMessages([
                    "items.{$index}.product_id" => 'Selected product does not belong to this shop.',
                ]);
            }

            if ($requireActiveInStock && (! $product->is_active || $product->stock_qty < $quantity)) {
                throw ValidationException::withMessages([
                    "items.{$index}.product_id" => $product->stock_qty <= 0
                        ? "{$product->name} is currently out of stock."
                        : "Only {$product->stock_qty} unit(s) of {$product->name} are available.",
                ]);
            }

            $unitPriceCents = (int) round(((float) $product->price) * 100);
            $subtotalCents += $unitPriceCents * $quantity;

            $preparedItems[] = [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'quantity' => $quantity,
                'unit_price' => number_format($unitPriceCents / 100, 2, '.', ''),
            ];
        }

        $deliveryCents = (int) round(((float) ($data['delivery_charge'] ?? 0)) * 100);
        $discountCents = (int) round(((float) ($data['discount'] ?? 0)) * 100);
        $advanceCents = (int) round(((float) ($data['advance_paid'] ?? 0)) * 100);

        $maxDiscountCents = $subtotalCents + $deliveryCents;
        if ($discountCents > $maxDiscountCents) {
            throw ValidationException::withMessages([
                'discount' => 'Discount cannot exceed subtotal plus delivery charge.',
            ]);
        }

        $totalCents = $subtotalCents + $deliveryCents - $discountCents;
        if ($advanceCents > $totalCents) {
            throw ValidationException::withMessages([
                'advance_paid' => 'Advance paid cannot exceed total amount.',
            ]);
        }

        $codCents = $totalCents - $advanceCents;

        return [
            'items' => $preparedItems,
            'subtotal' => number_format($subtotalCents / 100, 2, '.', ''),
            'delivery_charge' => number_format($deliveryCents / 100, 2, '.', ''),
            'discount' => number_format($discountCents / 100, 2, '.', ''),
            'total_amount' => number_format($totalCents / 100, 2, '.', ''),
            'advance_paid' => number_format($advanceCents / 100, 2, '.', ''),
            'cod_amount' => number_format($codCents / 100, 2, '.', ''),
        ];
    }

    private function syncItems(Order $order, array $items): void
    {
        foreach ($items as $item) {
            OrderItem::query()->create([
                'tenant_id' => $order->tenant_id,
                'order_id' => $order->id,
                'product_id' => $item['product_id'],
                'product_name' => $item['product_name'],
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
            ]);
        }
    }
}
