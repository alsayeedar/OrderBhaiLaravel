<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockService
{
    public function checkAndDeduct(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $quantitiesByProduct = $this->aggregateQuantities($order);

            if ($quantitiesByProduct === []) {
                return;
            }

            $products = Product::withoutGlobalScopes()
                ->withTrashed()
                ->where('tenant_id', $order->tenant_id)
                ->whereIn('id', array_keys($quantitiesByProduct))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $shortages = [];

            foreach ($quantitiesByProduct as $productId => $neededQty) {
                $product = $products->get($productId);

                if (! $product) {
                    $shortages[] = "Product #{$productId} (unavailable)";
                    continue;
                }

                if ($product->stock_qty < $neededQty) {
                    $shortages[] = "{$product->name} (available: {$product->stock_qty}, needed: {$neededQty})";
                }
            }

            if ($shortages !== []) {
                throw ValidationException::withMessages([
                    'stock' => 'Insufficient stock for: '.implode(', ', $shortages).'.',
                ]);
            }

            foreach ($quantitiesByProduct as $productId => $neededQty) {
                $products->get($productId)->decrement('stock_qty', $neededQty);
            }
        });
    }

    public function restore(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $quantitiesByProduct = $this->aggregateQuantities($order);

            if ($quantitiesByProduct === []) {
                return;
            }

            $products = Product::withoutGlobalScopes()
                ->withTrashed()
                ->where('tenant_id', $order->tenant_id)
                ->whereIn('id', array_keys($quantitiesByProduct))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($quantitiesByProduct as $productId => $qty) {
                $product = $products->get($productId);

                if ($product) {
                    $product->increment('stock_qty', $qty);
                }
            }
        });
    }

    /**
     * @return array<int, int>
     */
    private function aggregateQuantities(Order $order): array
    {
        $items = $order->items()->get(['product_id', 'quantity']);
        $totals = [];

        foreach ($items as $item) {
            $totals[$item->product_id] = ($totals[$item->product_id] ?? 0) + (int) $item->quantity;
        }

        return $totals;
    }
}
