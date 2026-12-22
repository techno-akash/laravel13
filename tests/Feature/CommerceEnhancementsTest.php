<?php

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\CartService;
use App\Services\PayPalService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function commerceAdmin(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['is_admin' => true])->save();

    return $admin;
}

/**
 * @return array{name: string, email: string, phone: string, address: string, payment_method: string}
 */
function commerceCheckoutPayload(string $method = 'cod'): array
{
    return [
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'phone' => '9876543210',
        'address' => '1 Main Street',
        'payment_method' => $method,
    ];
}

test('different variations of the same product stay as separate cart lines', function () {
    $product = Product::factory()->create(['type' => 'variable', 'price' => 10, 'stock' => 10]);
    $red = $product->variations()->create(['price' => 11, 'stock' => 4]);
    $blue = $product->variations()->create(['price' => 12, 'stock' => 5]);

    $this->post(route('cart.add', $product), ['quantity' => 2, 'variation_id' => $red->id])->assertRedirect();
    $this->post(route('cart.add', $product), ['quantity' => 1, 'variation_id' => $blue->id])->assertRedirect();

    expect(app(CartService::class)->items())->toHaveCount(2)
        ->and(app(CartService::class)->count())->toBe(3);

    $this->patch(route('cart.update', $product), ['quantity' => 9, 'variation_id' => $red->id])->assertRedirect();

    expect(app(CartService::class)->count())->toBe(5)
        ->and(app(CartService::class)->items()[$product->id.':'.$red->id]['quantity'])->toBe(4);

    $this->delete(route('cart.remove', $product), ['variation_id' => $blue->id])->assertRedirect();

    expect(array_keys(app(CartService::class)->items()))->toBe([$product->id.':'.$red->id]);
});

test('cart totals include configured shipping and tax with a free shipping threshold', function () {
    Setting::put('shipping_flat_rate', '15');
    Setting::put('tax_rate', '10');

    $product = Product::factory()->create(['price' => 100, 'stock' => 5]);
    $this->post(route('cart.add', $product), ['quantity' => 1]);

    $cart = app(CartService::class);

    expect($cart->subtotal())->toBe(100.0)
        ->and($cart->shipping())->toBe(15.0)
        ->and($cart->tax())->toBe(10.0)
        ->and($cart->total())->toBe(125.0);

    Setting::put('free_shipping_threshold', '100');

    expect($cart->shipping())->toBe(0.0)
        ->and($cart->total())->toBe(110.0);
});

test('placing an order persists shipping and tax in the charged total', function () {
    Setting::put('shipping_flat_rate', '12');
    Setting::put('tax_rate', '5');

    $user = User::factory()->create();
    $product = Product::factory()->create(['price' => 100, 'stock' => 5]);

    $this->actingAs($user)->post(route('cart.add', $product), ['quantity' => 1]);
    $this->post(route('checkout.store'), commerceCheckoutPayload())->assertRedirect();

    $order = Order::query()->sole();

    expect((float) $order->subtotal)->toBe(100.0)
        ->and((float) $order->shipping)->toBe(12.0)
        ->and((float) $order->tax)->toBe(5.0)
        ->and((float) $order->total)->toBe(117.0)
        ->and($user->orders()->count())->toBe(1);
});

test('a customer can cancel an unshipped order and stock plus coupon usage are restored', function () {
    $coupon = Coupon::factory()->create(['code' => 'SAVE10', 'type' => 'fixed', 'value' => 10, 'min_total' => 0, 'usage_limit' => 5]);
    $user = User::factory()->create();
    $product = Product::factory()->create(['price' => 100, 'stock' => 5]);

    $this->actingAs($user);
    $this->post(route('cart.add', $product), ['quantity' => 2]);
    $this->post(route('cart.coupon'), ['code' => 'SAVE10']);
    $this->post(route('checkout.store'), commerceCheckoutPayload())->assertRedirect();

    $order = Order::query()->sole();

    expect($product->fresh()->stock)->toBe(3)
        ->and($coupon->fresh()->used_count)->toBe(1);

    $this->post(route('orders.cancel', $order))->assertRedirect(route('orders.show', $order));

    expect($order->fresh()->status)->toBe('cancelled')
        ->and($order->fresh()->stock_restored_at)->not->toBeNull()
        ->and($product->fresh()->stock)->toBe(5)
        ->and($coupon->fresh()->used_count)->toBe(0);

    $this->post(route('orders.cancel', $order))->assertSessionHas('error');

    expect($product->fresh()->stock)->toBe(5);
});

test('a customer cannot cancel a shipped, paid, or another users order', function () {
    $owner = User::factory()->create();
    $product = Product::factory()->create(['price' => 50, 'stock' => 5]);

    $this->actingAs($owner)->post(route('cart.add', $product), ['quantity' => 1]);
    $this->post(route('checkout.store'), commerceCheckoutPayload())->assertRedirect();
    $order = Order::query()->sole();

    $this->actingAs(User::factory()->create())
        ->post(route('orders.cancel', $order))
        ->assertForbidden();

    $order->update(['status' => 'shipped']);

    $this->actingAs($owner)
        ->post(route('orders.cancel', $order))
        ->assertSessionHas('error');

    expect($order->fresh()->status)->toBe('shipped');

    $order->update(['status' => 'processing', 'payment_status' => 'paid']);

    $this->actingAs($owner)
        ->post(route('orders.cancel', $order))
        ->assertSessionHas('error');

    expect($order->fresh()->status)->toBe('processing');
});

test('admin cancellation restores stock exactly once', function () {
    $admin = commerceAdmin();
    $user = User::factory()->create();
    $product = Product::factory()->create(['price' => 40, 'stock' => 6]);

    $this->actingAs($user)->post(route('cart.add', $product), ['quantity' => 2]);
    $this->post(route('checkout.store'), commerceCheckoutPayload())->assertRedirect();
    $order = Order::query()->sole();

    expect($product->fresh()->stock)->toBe(4);

    $this->actingAs($admin)
        ->patch(route('admin.orders.update', $order), ['status' => 'cancelled'])
        ->assertRedirect();

    expect($order->fresh()->status)->toBe('cancelled')
        ->and($product->fresh()->stock)->toBe(6);

    $this->actingAs($admin)
        ->patch(route('admin.orders.update', $order), ['status' => 'cancelled'])
        ->assertRedirect();

    expect($product->fresh()->stock)->toBe(6);
});

test('an admin can refund a paid order and stock plus coupon usage are restored', function () {
    config()->set('services.paypal.client_id', null);
    config()->set('services.paypal.secret', null);

    $admin = commerceAdmin();
    $user = User::factory()->create();
    $coupon = Coupon::factory()->create(['code' => 'SAVE5', 'type' => 'fixed', 'value' => 5, 'min_total' => 0]);
    $product = Product::factory()->create(['price' => 50, 'stock' => 5]);
    $variation = $product->variations()->create(['price' => 55, 'stock' => 3]);
    $product->update(['type' => 'variable', 'stock' => 8]);

    $this->actingAs($user);
    $this->post(route('cart.add', $product), ['quantity' => 2, 'variation_id' => $variation->id]);
    $this->post(route('cart.coupon'), ['code' => 'SAVE5']);
    $this->post(route('checkout.store'), commerceCheckoutPayload('paypal'))->assertRedirect();

    $order = Order::query()->sole();

    expect($order->payment_status)->toBe('paid')
        ->and($product->fresh()->stock)->toBe(6)
        ->and($variation->fresh()->stock)->toBe(1)
        ->and($coupon->fresh()->used_count)->toBe(1);

    $this->actingAs($admin)
        ->post(route('admin.orders.refund', $order))
        ->assertRedirect();

    expect($order->fresh()->payment_status)->toBe('refunded')
        ->and($order->fresh()->status)->toBe('cancelled')
        ->and($order->fresh()->refunded_at)->not->toBeNull()
        ->and($product->fresh()->stock)->toBe(8)
        ->and($variation->fresh()->stock)->toBe(3)
        ->and($coupon->fresh()->used_count)->toBe(0);
});

test('a failed paypal capture cancels the order and restores stock', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['price' => 30, 'stock' => 5]);

    $this->actingAs($user)->post(route('cart.add', $product), ['quantity' => 2]);
    $this->post(route('checkout.store'), commerceCheckoutPayload())->assertRedirect();
    $order = Order::query()->sole();
    $order->update(['payment_method' => 'paypal', 'paypal_order_id' => 'PP-FAIL']);

    $paypal = Mockery::mock(PayPalService::class);
    $paypal->shouldReceive('captureOrder')->once()->with('PP-FAIL')->andReturn(false);
    $this->app->instance(PayPalService::class, $paypal);

    expect($product->fresh()->stock)->toBe(3);

    $this->get(route('payment.paypal.return', ['token' => 'PP-FAIL']))
        ->assertRedirect(route('checkout.index'));

    expect($order->fresh()->payment_status)->toBe('failed')
        ->and($order->fresh()->status)->toBe('cancelled')
        ->and($product->fresh()->stock)->toBe(5);
});

test('coupon usage limits and per-user limits are enforced', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['price' => 50, 'stock' => 20]);
    $limited = Coupon::factory()->create(['code' => 'ONCE', 'type' => 'fixed', 'value' => 5, 'min_total' => 0, 'usage_limit' => 1]);
    $perUser = Coupon::factory()->create(['code' => 'PERSON', 'type' => 'fixed', 'value' => 5, 'min_total' => 0, 'per_user_limit' => 1]);

    $this->actingAs($user);

    $this->post(route('cart.add', $product), ['quantity' => 1]);
    $this->post(route('cart.coupon'), ['code' => 'ONCE'])->assertSessionHasNoErrors();
    $this->post(route('checkout.store'), commerceCheckoutPayload())->assertRedirect();

    expect($limited->fresh()->used_count)->toBe(1);

    $this->post(route('cart.add', $product), ['quantity' => 1]);
    $this->post(route('cart.coupon'), ['code' => 'ONCE'])->assertSessionHas('error');

    $this->post(route('cart.coupon'), ['code' => 'PERSON'])->assertSessionHasNoErrors();
    $this->post(route('checkout.store'), commerceCheckoutPayload())->assertRedirect();

    $this->post(route('cart.add', $product), ['quantity' => 1]);
    $this->post(route('cart.coupon'), ['code' => 'PERSON'])->assertSessionHas('error');

    expect($perUser->fresh()->used_count)->toBe(1);
});

test('a product can be created with a unique sku and found by sku search', function () {
    $admin = commerceAdmin();

    $this->actingAs($admin)
        ->post(route('admin.products.store'), [
            'name' => 'Trail Backpack',
            'sku' => 'TRAIL-001',
            'price' => 75,
            'stock' => 8,
            'type' => 'simple',
        ])
        ->assertRedirect(route('admin.products.index'));

    $this->assertDatabaseHas('products', ['name' => 'Trail Backpack', 'sku' => 'TRAIL-001']);

    $this->actingAs($admin)
        ->post(route('admin.products.store'), [
            'name' => 'Duplicate Backpack',
            'sku' => 'TRAIL-001',
            'price' => 75,
            'stock' => 8,
            'type' => 'simple',
        ])
        ->assertSessionHasErrors('sku');

    $this->get(route('home', ['q' => 'TRAIL-001']))
        ->assertOk()
        ->assertSee('Trail Backpack')
        ->assertDontSee('Duplicate Backpack');
});

test('storefront products can be sorted and filtered by price range', function () {
    Product::factory()->create(['name' => 'Cheap Lamp', 'price' => 10, 'is_featured' => false]);
    Product::factory()->create(['name' => 'Mid Lamp', 'price' => 50, 'is_featured' => false]);
    Product::factory()->create(['name' => 'Expensive Lamp', 'price' => 100, 'is_featured' => false]);

    $this->get(route('home', ['sort' => 'price-asc']))
        ->assertOk()
        ->assertSee('Sort: Price: Low to High')
        ->assertSee('aria-label="Remove Sort: Price: Low to High filter"', false)
        ->assertSeeInOrder(['Cheap Lamp', 'Mid Lamp', 'Expensive Lamp']);

    $this->get(route('home', ['sort' => 'price-desc']))
        ->assertOk()
        ->assertSeeInOrder(['Expensive Lamp', 'Mid Lamp', 'Cheap Lamp']);

    $this->get(route('home', ['min_price' => 40, 'max_price' => 60]))
        ->assertOk()
        ->assertSee('Price: $40.00 – $60.00')
        ->assertSee('aria-label="Remove Price: $40.00 – $60.00 filter"', false)
        ->assertSee('Mid Lamp')
        ->assertDontSee('Cheap Lamp')
        ->assertDontSee('Expensive Lamp');

    $this->get(route('home', ['min_price' => 80, 'max_price' => 20]))
        ->assertSessionHasErrors('max_price');
});

test('an admin can export orders as csv while customers cannot', function () {
    $customer = User::factory()->create();
    $product = Product::factory()->create(['price' => 42, 'stock' => 3]);

    $this->actingAs($customer)->post(route('cart.add', $product), ['quantity' => 1]);
    $this->post(route('checkout.store'), commerceCheckoutPayload())->assertRedirect();
    $order = Order::query()->sole();

    $this->actingAs($customer)
        ->get(route('admin.orders.export'))
        ->assertForbidden();

    $response = $this->actingAs(commerceAdmin())
        ->get(route('admin.orders.export'))
        ->assertOk()
        ->assertDownload();

    $csv = $response->streamedContent();

    expect($csv)
        ->toContain('Order,Customer,Email')
        ->toContain($order->id.',"John Doe",john@example.com')
        ->toContain('42.00');
});

test('related products prefer the same category', function () {
    $category = Category::factory()->create();
    $product = Product::factory()->create(['category_id' => $category->id]);
    $sameCategory = Product::factory()->create(['name' => 'Same Category Item', 'category_id' => $category->id]);
    $otherCategory = Product::factory()->create(['name' => 'Other Category Item']);

    $this->get(route('products.show', $product))
        ->assertOk()
        ->assertSeeInOrder([$sameCategory->name, $otherCategory->name]);
});
