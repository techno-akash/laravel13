<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Http;

class PayPalService
{
    public function configured(): bool
    {
        return filled(config('services.paypal.client_id')) && filled(config('services.paypal.secret'));
    }

    private function baseUrl(): string
    {
        return config('services.paypal.mode') === 'live'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';
    }

    private function accessToken(): string
    {
        $response = Http::asForm()
            ->timeout(15)
            ->withBasicAuth(config('services.paypal.client_id'), config('services.paypal.secret'))
            ->post($this->baseUrl().'/v1/oauth2/token', ['grant_type' => 'client_credentials'])
            ->throw();

        return (string) $response->json('access_token');
    }

    /**
     * @return array{id: string, approve_url: string}
     */
    public function createOrder(Order $order): array
    {
        $response = Http::withToken($this->accessToken())
            ->timeout(15)
            ->post($this->baseUrl().'/v2/checkout/orders', [
                'intent' => 'CAPTURE',
                'purchase_units' => [[
                    'reference_id' => (string) $order->id,
                    'amount' => [
                        'currency_code' => config('services.paypal.currency', 'USD'),
                        'value' => number_format((float) $order->total, 2, '.', ''),
                    ],
                ]],
                'application_context' => [
                    'return_url' => route('payment.paypal.return'),
                    'cancel_url' => route('payment.paypal.cancel', $order),
                ],
            ])->throw();

        $links = collect($response->json('links'));
        $approve = $links->firstWhere('rel', 'approve') ?? $links->firstWhere('rel', 'payer-action');

        return [
            'id' => (string) $response->json('id'),
            'approve_url' => (string) ($approve['href'] ?? ''),
        ];
    }

    public function captureOrder(string $paypalOrderId): bool
    {
        $response = Http::withToken($this->accessToken())
            ->timeout(15)
            ->post($this->baseUrl().'/v2/checkout/orders/'.$paypalOrderId.'/capture')
            ->throw();

        return $response->json('status') === 'COMPLETED';
    }
}
