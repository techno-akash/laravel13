<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class StripeService
{
    public function configured(): bool
    {
        return filled(config('services.stripe.secret'));
    }

    public function currency(): string
    {
        return strtoupper((string) config('services.stripe.currency', config('services.paypal.currency', 'USD')));
    }

    /**
     * @return array{id: string, url: string}
     */
    public function createCheckoutSession(Order $order): array
    {
        $response = Http::asForm()
            ->withToken((string) config('services.stripe.secret'))
            ->timeout(15)
            ->post('https://api.stripe.com/v1/checkout/sessions', [
                'mode' => 'payment',
                'success_url' => route('payment.stripe.return').'?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('payment.stripe.cancel', $order),
                'customer_email' => $order->email,
                'client_reference_id' => (string) $order->id,
                'metadata[order_id]' => (string) $order->id,
                'line_items[0][quantity]' => 1,
                'line_items[0][price_data][currency]' => strtolower($this->currency()),
                'line_items[0][price_data][unit_amount]' => (int) round((float) $order->total * 100),
                'line_items[0][price_data][product_data][name]' => 'Order #'.$order->id.' - '.config('app.store_name'),
            ]);

        if ($response->failed()) {
            Log::error('Stripe checkout session creation failed.', [
                'order_id' => $order->id,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return ['id' => '', 'url' => ''];
        }

        return [
            'id' => (string) $response->json('id'),
            'url' => (string) $response->json('url'),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function retrieveSession(string $sessionId): ?array
    {
        if (! $this->configured() || $sessionId === '') {
            return null;
        }

        $response = Http::withToken((string) config('services.stripe.secret'))
            ->timeout(15)
            ->get('https://api.stripe.com/v1/checkout/sessions/'.rawurlencode($sessionId));

        return $response->successful() && is_array($response->json()) ? $response->json() : null;
    }

    public function verifyWebhook(string $payload, ?string $signatureHeader, ?string $secret = null, int $tolerance = 300): bool
    {
        $secret ??= config('services.stripe.webhook_secret');

        if (blank($secret) || blank($signatureHeader)) {
            return false;
        }

        $timestamp = null;
        $signatures = [];

        foreach (explode(',', $signatureHeader) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');

            if ($key === 't') {
                $timestamp = $value;
            } elseif ($key === 'v1') {
                $signatures[] = $value;
            }
        }

        if ($timestamp === null || $signatures === [] || ! ctype_digit($timestamp) || abs(time() - (int) $timestamp) > $tolerance) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$payload, (string) $secret);

        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }
}
