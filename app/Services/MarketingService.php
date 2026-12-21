<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariation;

class MarketingService
{
    public const SETTINGS = [
        'google_site_verification',
        'bing_site_verification',
        'google_tag_manager_id',
        'google_analytics_id',
        'meta_pixel_id',
    ];

    /** @return array{name: string, data: array<string, mixed>} */
    public function viewItem(Product $product, ?ProductVariation $variation): array
    {
        $price = (float) ($variation?->price ?? $product->price);

        return [
            'name' => 'view_item',
            'data' => [
                'currency' => config('services.paypal.currency', 'USD'),
                'value' => $price,
                'items' => [[
                    'item_id' => (string) $product->id,
                    'item_name' => $product->name,
                    'price' => $price,
                    'quantity' => 1,
                ]],
            ],
        ];
    }

    /** @return array{name: string, data: array<string, mixed>}|null */
    public function purchase(Order $order): ?array
    {
        $cashOnDelivery = $order->payment_method === 'cod';
        $livePayPal = $order->payment_method === 'paypal' && $order->isPaid()
            && config('services.paypal.mode') === 'live' && filled($order->paypal_order_id);

        if ($order->isCancelled() || $order->payment_status === 'failed' || (! $cashOnDelivery && ! $livePayPal)) {
            return null;
        }

        return [
            'name' => 'purchase',
            'data' => [
                'transaction_id' => (string) $order->id,
                'currency' => $cashOnDelivery ? 'USD' : config('services.paypal.currency', 'USD'),
                'value' => (float) $order->total,
                'items' => $order->items->map(fn (OrderItem $item): array => [
                    'item_id' => (string) ($item->product_id ?? $item->id),
                    'item_name' => $item->product_name,
                    'price' => (float) $item->price,
                    'quantity' => (int) $item->quantity,
                ])->values()->all(),
            ],
        ];
    }
}
