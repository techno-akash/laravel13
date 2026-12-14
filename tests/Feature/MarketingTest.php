<?php

use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('only administrators can save validated marketing integration settings', function () {
    $customer = User::factory()->create();
    $admin = User::factory()->create();
    $admin->forceFill(['is_admin' => true])->save();
    $route = route('admin.marketing.update');

    $this->actingAs($customer)->put($route, ['google_tag_manager_id' => 'GTM-EXAMPLE'])->assertForbidden();
    $this->actingAs($admin)->put($route, ['google_tag_manager_id' => '<script>bad()</script>'])
        ->assertSessionHasErrors('google_tag_manager_id');
    $this->put($route, ['google_tag_manager_id' => 'GTM-EXAMPLE', 'google_analytics_id' => 'G-EXAMPLE'])
        ->assertSessionHasErrors('google_tag_manager_id');
    $this->put($route, [
        'google_site_verification' => 'google_verify-test',
        'bing_site_verification' => 'AB123CD',
        'google_tag_manager_id' => 'GTM-EXAMPLE',
    ])->assertRedirect(route('admin.marketing.edit'));

    $this->get(route('admin.marketing.edit'))->assertOk()->assertSee('Tag Manager')->assertDontSee('id="marketing-consent"', false);
    $this->get('/')->assertDontSee('id="marketing-consent"', false);
    $this->post(route('logout'))->assertRedirect();

    $this->get('/')
        ->assertOk()
        ->assertSee('<meta name="google-site-verification" content="google_verify-test">', false)
        ->assertSee('<meta name="msvalidate.01" content="AB123CD">', false)
        ->assertSee('GTM-EXAMPLE')
        ->assertSee('Cookie preferences');
});

test('storefront offers tracking controls only when a provider is configured', function () {
    $this->get('/')->assertDontSee('id="marketing-consent"', false);

    Setting::put('google_analytics_id', 'G-EXAMPLE');
    Setting::put('meta_pixel_id', '12345678');

    $this->get('/')->assertSee('id="marketing-consent"', false)
        ->assertSee('G-EXAMPLE')->assertSee('12345678')
        ->assertDontSee('<script src="https://www.googletagmanager.com', false)
        ->assertDontSee('<script src="https://connect.facebook.net', false);
});

test('an order confirmation prepares an ecommerce purchase event without customer details', function () {
    $customer = User::factory()->create();
    $product = Product::factory()->create(['name' => 'Desk lamp', 'price' => 25, 'stock' => 3, 'type' => 'simple']);
    $this->actingAs($customer)->post(route('cart.add', $product), ['quantity' => 2])->assertRedirect();
    $this->post(route('checkout.store'), [
        'name' => 'Customer Name', 'email' => 'customer-private@example.com', 'phone' => '9876543210',
        'address' => 'Customer private address', 'payment_method' => 'cod',
    ])->assertRedirect();

    $order = $customer->orders()->sole();
    $this->get(route('checkout.success', $order))->assertOk()->assertViewHas('marketingEvent', [
        'name' => 'purchase',
        'data' => [
            'transaction_id' => (string) $order->id,
            'currency' => 'USD',
            'value' => 50.0,
            'items' => [['item_id' => (string) $product->id, 'item_name' => 'Desk lamp', 'price' => 25.0, 'quantity' => 2]],
        ],
    ]);

    $order->update(['payment_method' => 'paypal', 'payment_status' => 'paid']);
    $this->get(route('checkout.success', $order))->assertOk()
        ->assertViewHas('marketingEvent', fn ($event): bool => $event === null);
});
