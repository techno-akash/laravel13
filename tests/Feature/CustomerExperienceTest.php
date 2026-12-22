<?php

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\User;
use App\Models\UserCart;
use App\Notifications\ResetPasswordNotification;
use App\Services\CartService;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

function experienceAdmin(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['is_admin' => true])->save();

    return $admin;
}

/**
 * @return array{name: string, email: string, phone: string, address: string, payment_method: string}
 */
function experienceCheckoutPayload(string $method = 'cod'): array
{
    return [
        'name' => 'Guest Buyer',
        'email' => 'guest@example.com',
        'phone' => '9876543210',
        'address' => '2 Market Road',
        'payment_method' => $method,
    ];
}

test('customers can request and complete a password reset', function () {
    Notification::fake();

    $user = User::factory()->create(['email' => 'reset@example.com']);

    $this->get(route('password.request'))->assertOk()->assertSee('Forgot password');

    $this->post(route('password.email'), ['email' => $user->email])
        ->assertSessionHas('status');

    $token = null;

    Notification::assertSentTo($user, ResetPasswordNotification::class, function (ResetPasswordNotification $notification) use (&$token): bool {
        $token = $notification->token;

        return filled($token);
    });

    $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
        ->assertOk()
        ->assertSee('Reset password');

    $this->post(route('password.store'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'NewSecret123',
        'password_confirmation' => 'NewSecret123',
    ])->assertRedirect(route('login'));

    expect(Hash::check('NewSecret123', $user->fresh()->password))->toBeTrue();

    $this->post(route('password.store'), [
        'token' => 'invalid-token',
        'email' => $user->email,
        'password' => 'AnotherSecret123',
        'password_confirmation' => 'AnotherSecret123',
    ])->assertSessionHasErrors('email');
});

test('customers can update their profile and password', function () {
    $user = User::factory()->create(['mobile' => '1111111111']);
    $other = User::factory()->create(['mobile' => '2222222222']);

    $this->actingAs($user)->get(route('account.index'))
        ->assertOk()
        ->assertSee($user->email);

    $this->put(route('account.update'), ['name' => 'Updated Name', 'mobile' => '9999999999'])
        ->assertSessionHas('success');

    expect($user->fresh()->name)->toBe('Updated Name')
        ->and($user->fresh()->mobile)->toBe('9999999999');

    $this->put(route('account.update'), ['name' => 'Updated Name', 'mobile' => $other->mobile])
        ->assertSessionHasErrors('mobile');

    $this->put(route('account.password'), [
        'current_password' => 'wrong-password',
        'password' => 'NewPassword123',
        'password_confirmation' => 'NewPassword123',
    ])->assertSessionHasErrors('current_password');

    $this->put(route('account.password'), [
        'current_password' => 'password',
        'password' => 'NewPassword123',
        'password_confirmation' => 'NewPassword123',
    ])->assertSessionHas('success');

    expect(Hash::check('NewPassword123', $user->fresh()->password))->toBeTrue();
});

test('guests can place an order and access it from their session', function () {
    $product = Product::factory()->create(['name' => 'Guest Lamp', 'price' => 40, 'stock' => 5]);

    $this->post(route('cart.add', $product), ['quantity' => 2]);
    $this->post(route('checkout.store'), experienceCheckoutPayload())->assertRedirect();

    $order = Order::query()->sole();

    expect($order->user_id)->toBeNull()
        ->and($product->fresh()->stock)->toBe(3);

    $this->get(route('checkout.success', $order))
        ->assertOk()
        ->assertSee('Order #'.$order->id);

    $this->get(route('orders.show', $order))
        ->assertOk()
        ->assertSee('Guest Buyer')
        ->assertSee('Order timeline');

    $this->get(route('orders.invoice', $order))
        ->assertOk()
        ->assertSee('Invoice')
        ->assertSee('Guest Lamp');

    $this->post(route('orders.returns.store', $order), ['reason' => 'Not delivered yet'])
        ->assertSessionHas('error');

    $this->flushSession();

    $this->get(route('orders.show', $order))->assertForbidden();
    $this->get(route('orders.invoice', $order))->assertForbidden();
});

test('guests can cancel their own unpaid order', function () {
    $product = Product::factory()->create(['price' => 20, 'stock' => 5]);

    $this->post(route('cart.add', $product), ['quantity' => 2]);
    $this->post(route('checkout.store'), experienceCheckoutPayload())->assertRedirect();

    $order = Order::query()->sole();

    $this->post(route('orders.cancel', $order))->assertRedirect(route('orders.show', $order));

    expect($order->fresh()->status)->toBe('cancelled')
        ->and($product->fresh()->stock)->toBe(5);

    $this->post(route('orders.cancel', $order))->assertSessionHas('error');
});

test('signed-in carts are saved and merged with the guest cart on login', function () {
    $user = User::factory()->create(['email' => 'merge@example.com']);
    $saved = Product::factory()->create(['name' => 'Saved Item', 'stock' => 5]);
    $guest = Product::factory()->create(['name' => 'Guest Item', 'stock' => 5]);

    $this->actingAs($user)->post(route('cart.add', $saved), ['quantity' => 2]);

    expect(UserCart::query()->where('user_id', $user->id)->first()?->items)->toHaveCount(1);

    $this->post(route('logout'));
    $this->post(route('cart.add', $guest), ['quantity' => 1]);

    $this->post(route('login.store'), [
        'email' => 'merge@example.com',
        'password' => 'password',
    ])->assertRedirect();

    $this->assertAuthenticatedAs($user);

    $cart = app(CartService::class);
    $items = $cart->items();

    expect($items)->toHaveCount(2)
        ->and($items[$saved->id.':0']['quantity'])->toBe(2)
        ->and($items[$guest->id.':0']['quantity'])->toBe(1)
        ->and($cart->count())->toBe(3)
        ->and(UserCart::query()->where('user_id', $user->id)->first()->items)->toHaveCount(2);

    $this->get(route('cart.index'))
        ->assertOk()
        ->assertSee('Saved Item')
        ->assertSee('Guest Item');
});

test('cart rejects out of stock or excessive quantities with a clear error', function () {
    $product = Product::factory()->create(['name' => 'Limited Item', 'stock' => 2]);

    $this->post(route('cart.add', $product), ['quantity' => 5])->assertSessionHas('error');
    expect(app(CartService::class)->items())->toBe([]);

    $this->post(route('cart.add', $product), ['quantity' => 2])->assertSessionHas('success');
    expect(app(CartService::class)->count())->toBe(2);

    $empty = Product::factory()->create(['stock' => 0]);
    $this->post(route('cart.add', $empty))->assertSessionHas('error');

    $variable = Product::factory()->create(['type' => 'variable', 'stock' => 5]);
    $variation = $variable->variations()->create(['price' => 15, 'stock' => 1]);
    $this->post(route('cart.add', $variable), ['quantity' => 2, 'variation_id' => $variation->id])
        ->assertSessionHas('error');

    expect(app(CartService::class)->count())->toBe(2);
});

test('admin custom total override is only applied when test pricing is enabled', function () {
    $admin = experienceAdmin();
    $product = Product::factory()->create(['price' => 50, 'stock' => 10]);

    config()->set('app.admin_test_pricing', false);

    $this->actingAs($admin)->post(route('cart.add', $product), ['quantity' => 1]);
    $this->get(route('checkout.index'))->assertOk()->assertDontSee('Admin test pricing');

    $this->post(route('checkout.store'), experienceCheckoutPayload() + ['custom_total' => 1])
        ->assertRedirect();

    $order = Order::query()->sole();
    expect((float) $order->total)->toBe(50.0);

    config()->set('app.admin_test_pricing', true);

    $this->post(route('cart.add', $product), ['quantity' => 1]);
    $this->get(route('checkout.index'))->assertOk()->assertSee('Admin test pricing');

    $this->post(route('checkout.store'), experienceCheckoutPayload() + ['custom_total' => 1])
        ->assertRedirect();

    expect((float) Order::query()->latest('id')->first()->total)->toBe(1.0);
});

test('scoped and first-order coupons only discount eligible items', function () {
    $user = User::factory()->create();
    $category = Category::factory()->create();
    $categoryProduct = Product::factory()->create(['price' => 100, 'stock' => 10, 'category_id' => $category->id]);
    $other = Product::factory()->create(['price' => 50, 'stock' => 10]);
    $shoes = Product::factory()->create(['price' => 80, 'stock' => 10]);

    Coupon::factory()->create(['code' => 'SHOES50', 'type' => 'percent', 'value' => 50, 'product_id' => $shoes->id]);
    Coupon::factory()->create(['code' => 'CAT10', 'type' => 'fixed', 'value' => 10, 'category_id' => $category->id]);
    Coupon::factory()->create(['code' => 'FIRST5', 'type' => 'fixed', 'value' => 5, 'first_order_only' => true]);

    $this->actingAs($user);
    $this->post(route('cart.add', $shoes), ['quantity' => 1]);
    $this->post(route('cart.add', $other), ['quantity' => 2]);

    $this->post(route('cart.coupon'), ['code' => 'SHOES50'])->assertSessionHasNoErrors();
    expect(app(CartService::class)->discount())->toBe(40.0);

    $this->post(route('cart.coupon'), ['code' => 'CAT10'])->assertSessionHas('error');
    expect(app(CartService::class)->discount())->toBe(40.0);

    $this->post(route('checkout.store'), experienceCheckoutPayload())->assertRedirect();

    $order = Order::query()->sole();
    expect((float) $order->discount)->toBe(40.0)
        ->and((float) $order->total)->toBe(140.0);

    $this->post(route('cart.add', $categoryProduct), ['quantity' => 1]);
    $this->post(route('cart.coupon'), ['code' => 'CAT10'])->assertSessionHasNoErrors();
    expect(app(CartService::class)->discount())->toBe(10.0);
    $this->post(route('cart.coupon'), ['code' => 'FIRST5'])->assertSessionHas('error');

    $newUser = User::factory()->create();
    $this->actingAs($newUser);
    $this->post(route('cart.add', $categoryProduct), ['quantity' => 1]);
    $this->post(route('cart.coupon'), ['code' => 'CAT10'])->assertSessionHasNoErrors();
    expect(app(CartService::class)->discount())->toBe(10.0);

    $this->post(route('cart.coupon'), ['code' => 'FIRST5'])->assertSessionHasNoErrors();
    expect(app(CartService::class)->discount())->toBe(5.0);
});

test('customers can manage a wishlist and see recently viewed products', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['name' => 'Wish Item', 'stock' => 5]);
    $recent = Product::factory()->create(['name' => 'Recent Item', 'stock' => 5]);

    $this->post(route('wishlist.store', $product))->assertRedirect(route('login'));

    $this->actingAs($user)->get(route('wishlist.index'))
        ->assertOk()
        ->assertSee('Your wishlist is empty');

    $this->post(route('wishlist.store', $product))->assertSessionHas('success');
    $this->post(route('wishlist.store', $product));

    expect($user->wishlists()->count())->toBe(1);

    $this->get(route('wishlist.index'))
        ->assertOk()
        ->assertSee('Wish Item');

    $this->get(route('products.show', $recent))->assertOk();
    $this->get(route('products.show', $product))
        ->assertOk()
        ->assertSee('Recently viewed')
        ->assertSee('Recent Item');

    $this->delete(route('wishlist.destroy', $product))->assertSessionHas('success');
    expect($user->wishlists()->count())->toBe(0);
});

test('delivered orders can request returns and admins can resolve or refund them', function () {
    config()->set('services.paypal.client_id', null);
    config()->set('services.paypal.secret', null);

    $admin = experienceAdmin();
    $customer = User::factory()->create();
    $product = Product::factory()->create(['price' => 60, 'stock' => 5]);

    $this->actingAs($customer)->post(route('cart.add', $product), ['quantity' => 1]);
    $this->post(route('checkout.store'), experienceCheckoutPayload('paypal'))->assertRedirect();

    $order = Order::query()->sole();

    expect($order->payment_status)->toBe('paid')
        ->and($product->fresh()->stock)->toBe(4);

    $this->post(route('orders.returns.store', $order), ['reason' => 'Damaged item'])
        ->assertSessionHas('error');

    $order->update(['status' => 'delivered', 'delivered_at' => now()]);

    $this->post(route('orders.returns.store', $order), ['reason' => 'Damaged item'])
        ->assertSessionHas('success');

    $return = $order->fresh()->returnRequest;

    expect($return)->not->toBeNull()
        ->and($return->status)->toBe('requested')
        ->and($return->user_id)->toBe($customer->id);

    $this->post(route('orders.returns.store', $order), ['reason' => 'Second request'])
        ->assertSessionHas('error');
    expect($order->returnRequest()->count())->toBe(1);

    $other = User::factory()->create();
    $this->actingAs($other)
        ->post(route('orders.returns.store', $order), ['reason' => 'Not mine'])
        ->assertForbidden();

    $this->actingAs($admin)->get(route('admin.returns.index'))
        ->assertOk()
        ->assertSee('Damaged item');

    $this->patch(route('admin.returns.update', $return), [
        'status' => 'approved',
        'admin_note' => 'Please ship it back',
    ])->assertRedirect();

    expect($return->fresh()->status)->toBe('approved')
        ->and($return->fresh()->admin_note)->toBe('Please ship it back')
        ->and($return->fresh()->resolved_at)->not->toBeNull();

    $this->patch(route('admin.returns.update', $return), [
        'status' => 'refunded',
        'admin_note' => 'Refunded',
    ])->assertRedirect();

    expect($return->fresh()->status)->toBe('refunded')
        ->and($order->fresh()->payment_status)->toBe('refunded')
        ->and($order->fresh()->status)->toBe('cancelled')
        ->and($product->fresh()->stock)->toBe(5);
});

test('admins can browse and filter customers', function () {
    $admin = experienceAdmin();
    $alice = User::factory()->create(['name' => 'Alice Buyer', 'email' => 'alice@example.com']);
    User::factory()->create(['name' => 'Bob Browser', 'email' => 'bob@example.com']);
    $product = Product::factory()->create(['price' => 30, 'stock' => 5]);

    $this->actingAs($alice)->post(route('cart.add', $product), ['quantity' => 2]);
    $this->post(route('checkout.store'), experienceCheckoutPayload())->assertRedirect();

    $this->actingAs($admin)->get(route('admin.customers.index'))
        ->assertOk()
        ->assertSee('Alice Buyer')
        ->assertSee('Bob Browser');

    $this->get(route('admin.customers.index', ['q' => 'alice']))
        ->assertOk()
        ->assertSee('Alice Buyer')
        ->assertDontSee('Bob Browser');

    $this->get(route('admin.customers.show', $alice))
        ->assertOk()
        ->assertSee('Alice Buyer')
        ->assertSee('$60.00');

    $this->actingAs($alice)->get(route('admin.customers.index'))->assertForbidden();
});

test('order status changes are recorded in the order timeline', function () {
    $admin = experienceAdmin();
    $customer = User::factory()->create();
    $product = Product::factory()->create(['price' => 25, 'stock' => 5]);

    $this->actingAs($customer)->post(route('cart.add', $product), ['quantity' => 1]);
    $this->post(route('checkout.store'), experienceCheckoutPayload())->assertRedirect();

    $order = Order::query()->sole();

    expect($order->statusHistories()->where('status', 'placed')->exists())->toBeTrue();

    $this->actingAs($admin)->patch(route('admin.orders.update', $order), [
        'status' => 'shipped',
        'carrier' => 'DHL',
        'tracking_number' => 'TRK123',
    ])->assertRedirect();

    $histories = $order->fresh()->statusHistories;

    expect($histories->pluck('status')->all())->toBe(['placed', 'shipped'])
        ->and($histories->last()->changed_by)->toBe($admin->id)
        ->and($histories->last()->note)->toContain('TRK123');

    $this->actingAs($customer)->get(route('orders.show', $order))
        ->assertOk()
        ->assertSee('Order timeline')
        ->assertSee('TRK123');
});

test('admins can open the dashboard when products are low on stock', function () {
    $admin = experienceAdmin();
    Product::factory()->create(['name' => 'Low Stock Widget', 'stock' => 2]);

    $this->actingAs($admin)->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Low Stock Products')
        ->assertSee('Low Stock Widget');
});

test('the best available coupon can be applied automatically from the cart', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['price' => 100, 'stock' => 10]);
    $otherProduct = Product::factory()->create(['price' => 100, 'stock' => 10]);

    Coupon::factory()->create(['code' => 'EXPIRED', 'type' => 'fixed', 'value' => 90, 'expires_at' => now()->subDay()]);
    Coupon::factory()->create(['code' => 'EXHAUSTED', 'type' => 'fixed', 'value' => 90, 'usage_limit' => 1, 'used_count' => 1]);
    Coupon::factory()->create(['code' => 'WRONGSCOPE', 'type' => 'percent', 'value' => 80, 'product_id' => $otherProduct->id]);
    Coupon::factory()->create(['code' => 'FIX10', 'type' => 'fixed', 'value' => 10]);
    Coupon::factory()->create(['code' => 'BEST20', 'type' => 'percent', 'value' => 20]);

    $this->actingAs($user)->post(route('cart.add', $product), ['quantity' => 1]);

    $this->get(route('cart.index'))
        ->assertOk()
        ->assertSee('Apply best coupon (BEST20)');

    $this->post(route('cart.coupon.best'))->assertSessionHas('success');

    expect(session('coupon'))->toBe('BEST20')
        ->and(app(CartService::class)->discount())->toBe(20.0)
        ->and(app(CartService::class)->total())->toBe(80.0);
});

test('auto coupon reports when no coupon is available', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['price' => 25, 'stock' => 5]);

    Coupon::factory()->create(['code' => 'MIN100', 'type' => 'fixed', 'value' => 10, 'min_total' => 100]);

    $this->actingAs($user)->post(route('cart.add', $product), ['quantity' => 1]);

    $this->get(route('cart.index'))
        ->assertOk()
        ->assertDontSee('Apply best coupon');

    $this->post(route('cart.coupon.best'))
        ->assertSessionHas('error', 'No coupon is available for your cart right now.');

    expect(session('coupon'))->toBeNull()
        ->and(app(CartService::class)->discount())->toBe(0.0);
});

test('product search supports multi-word queries and variation skus', function () {
    $shirt = Product::factory()->create([
        'name' => 'Blue Cotton Shirt',
        'description' => 'Soft everyday wear',
        'is_featured' => false,
    ]);
    Product::factory()->create([
        'name' => 'Red Cotton Shirt',
        'description' => 'Soft everyday wear',
        'is_featured' => false,
    ]);
    $variable = Product::factory()->create([
        'name' => 'Weather Jacket',
        'description' => 'All season outerwear',
        'type' => 'variable',
        'stock' => 0,
        'is_featured' => false,
    ]);
    ProductVariation::query()->create([
        'product_id' => $variable->id,
        'sku' => 'JACKET-RAIN-XL',
        'price' => 120,
        'stock' => 4,
    ]);

    $this->get(route('home', ['q' => 'blue shirt']))
        ->assertOk()
        ->assertSee('Blue Cotton Shirt')
        ->assertDontSee('Red Cotton Shirt');

    $this->get(route('home', ['q' => 'JACKET-RAIN-XL']))
        ->assertOk()
        ->assertSee('Weather Jacket')
        ->assertDontSee('Blue Cotton Shirt');

    $this->get(route('products.search.suggestions', ['q' => 'JACKET-RAIN-XL']))
        ->assertOk()
        ->assertSee('Weather Jacket');
});

test('search results rank closer name matches first when no sort is selected', function () {
    Product::factory()->create(['name' => 'Light Trail Runner', 'description' => 'Grip sole', 'is_featured' => false]);
    Product::factory()->create(['name' => 'Trail Runner Pro', 'description' => 'Grip sole', 'is_featured' => false]);
    Product::factory()->create(['name' => 'Trail Runner', 'description' => 'Grip sole', 'is_featured' => false]);

    $this->get(route('home', ['q' => 'Trail Runner']))
        ->assertOk()
        ->assertSeeInOrder(['Trail Runner', 'Trail Runner Pro', 'Light Trail Runner']);
});

test('customers can filter catalog results to in-stock products', function () {
    Product::factory()->create(['name' => 'Available Widget', 'stock' => 5, 'is_featured' => false]);
    Product::factory()->create(['name' => 'Sold Out Widget', 'stock' => 0, 'is_featured' => false]);
    $variable = Product::factory()->create([
        'name' => 'Variation Stock Widget',
        'type' => 'variable',
        'stock' => 0,
        'is_featured' => false,
    ]);
    ProductVariation::query()->create([
        'product_id' => $variable->id,
        'sku' => 'VAR-STOCK-1',
        'price' => 15,
        'stock' => 3,
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Available Widget')
        ->assertSee('Sold Out Widget');

    $this->get(route('home', ['in_stock' => 1]))
        ->assertOk()
        ->assertSee('Available Widget')
        ->assertSee('Variation Stock Widget')
        ->assertDontSee('Sold Out Widget')
        ->assertSee('In stock only')
        ->assertSee('aria-label="Remove In stock only filter"', false)
        ->assertSee('Showing 1–2 of 2 products');
});

test('storefront pages show breadcrumb navigation', function () {
    $category = Category::factory()->create(['name' => 'Outdoor Gear']);
    $product = Product::factory()->create([
        'name' => 'Trail Pack',
        'category_id' => $category->id,
        'stock' => 4,
        'is_featured' => false,
    ]);
    $customer = User::factory()->create();

    $this->get(route('home', ['category' => $category->slug]))
        ->assertOk()
        ->assertSee('aria-label="Breadcrumb"', false)
        ->assertSee('Outdoor Gear');

    $this->get(route('products.show', $product))
        ->assertOk()
        ->assertSee('aria-label="Breadcrumb"', false)
        ->assertSee(route('home', ['category' => $category->slug]), false)
        ->assertSee('Trail Pack');

    $this->actingAs($customer)->post(route('cart.add', $product), ['quantity' => 1]);
    $this->get(route('cart.index'))
        ->assertOk()
        ->assertSee('aria-label="Breadcrumb"', false)
        ->assertSee('Cart');

    $this->get(route('checkout.index'))
        ->assertOk()
        ->assertSee('aria-label="Breadcrumb"', false)
        ->assertSee('Checkout');

    $this->post(route('checkout.store'), experienceCheckoutPayload())->assertRedirect();
    $order = Order::query()->sole();

    $this->get(route('orders.show', $order))
        ->assertOk()
        ->assertSee('aria-label="Breadcrumb"', false)
        ->assertSee('My orders')
        ->assertSee('Order #'.$order->id);

    $this->get(route('account.index'))
        ->assertOk()
        ->assertSee('aria-label="Breadcrumb"', false)
        ->assertSee('My account');
});

test('admins can view a date-range sales report with totals and exports', function () {
    $admin = experienceAdmin();
    $customer = User::factory()->create();
    $bestseller = Product::factory()->create(['name' => 'Report Bestseller', 'price' => 100, 'stock' => 20, 'is_featured' => false]);
    $regular = Product::factory()->create(['name' => 'Report Regular', 'price' => 50, 'stock' => 20, 'is_featured' => false]);
    $cancelledProduct = Product::factory()->create(['name' => 'Cancelled Report Item', 'price' => 500, 'stock' => 10, 'is_featured' => false]);
    $oldProduct = Product::factory()->create(['name' => 'Old Report Item', 'price' => 999, 'stock' => 10, 'is_featured' => false]);

    $placeOrder = function (Product $product, int $quantity) use ($customer): Order {
        $this->actingAs($customer)->post(route('cart.add', $product), ['quantity' => $quantity]);
        $this->post(route('checkout.store'), experienceCheckoutPayload())->assertRedirect();
        $this->post(route('logout'));

        return Order::query()->latest('id')->firstOrFail();
    };

    $paidOrder = $placeOrder($bestseller, 2);
    $paidOrder->forceFill(['created_at' => now()->subDays(2), 'payment_status' => 'paid'])->save();

    $pendingOrder = $placeOrder($regular, 1);
    $pendingOrder->forceFill(['created_at' => now()->subDay()])->save();

    $cancelledOrder = $placeOrder($cancelledProduct, 1);
    $cancelledOrder->forceFill(['created_at' => now()->subDay(), 'status' => 'cancelled'])->save();

    $oldOrder = $placeOrder($oldProduct, 1);
    $oldOrder->forceFill(['created_at' => now()->subDays(60)])->save();

    $range = ['from' => now()->subDays(7)->toDateString(), 'to' => now()->toDateString()];

    $this->actingAs($admin)->get(route('admin.reports.sales', $range))
        ->assertOk()
        ->assertSee(config('app.store_name'))
        ->assertSee('Sales Report')
        ->assertSee('Download Excel')
        ->assertSee('Print')
        ->assertDontSee('Download CSV')
        ->assertSee(route('admin.reports.sales.print', $range))
        ->assertSee('$250.00')
        ->assertSee('$200.00')
        ->assertSee('Report Bestseller')
        ->assertSee('Report Regular')
        ->assertDontSee('Cancelled Report Item')
        ->assertDontSee('Old Report Item');

    $this->get(route('admin.reports.sales.print', $range))
        ->assertOk()
        ->assertSee(config('app.store_name'))
        ->assertSee('Sales Report')
        ->assertSee(Carbon::parse($range['from'])->format('m/d/Y').' - '.Carbon::parse($range['to'])->format('m/d/Y'))
        ->assertSee('Summary')
        ->assertSee('Daily Breakdown')
        ->assertSee('Top Products')
        ->assertSee('Report Bestseller')
        ->assertSee('window.print()')
        ->assertSee('report-header', false)
        ->assertDontSee('admin-topbar')
        ->assertDontSee('Cancelled Report Item')
        ->assertDontSee('Old Report Item');

    $export = $this->get(route('admin.reports.sales.export', $range))
        ->assertOk()
        ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    expect($export->headers->get('content-disposition'))->toContain('.xlsx');

    $tmp = tempnam(sys_get_temp_dir(), 'sales-xlsx-');
    file_put_contents($tmp, $export->getContent());
    $zip = new ZipArchive;
    expect($zip->open($tmp))->toBeTrue();

    $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
    $styles = $zip->getFromName('xl/styles.xml');
    $core = $zip->getFromName('docProps/core.xml');
    $zip->close();
    unlink($tmp);

    expect($sheet)->toBeString()
        ->toContain(config('app.store_name'))
        ->toContain('Sales Report')
        ->toContain(Carbon::parse($range['from'])->format('m/d/Y').' - '.Carbon::parse($range['to'])->format('m/d/Y'))
        ->toContain('Date')
        ->toContain('Units Sold')
        ->toContain('Report Bestseller')
        ->toContain('<mergeCell ref="A7:C7"/>')
        ->toContain('<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>')
        ->toContain('showGridLines="1"')
        ->toContain('orientation="landscape"')
        ->toContain('width="26"')
        ->not->toContain('Old Report Item')
        ->not->toContain('Cancelled Report Item');

    expect($styles)->toBeString()
        ->toContain('<b/>')
        ->toContain('formatCode="&quot;$&quot;#,##0.00"')
        ->toContain('formatCode="mm/dd/yyyy"')
        ->toContain('numFmtId="165"');

    expect($core)->toBeString()->toContain('<dc:title>Sales Report</dc:title>');

    $this->actingAs($admin)->get('/admin/reports/sales/export/csv')->assertNotFound();

    $this->get(route('admin.reports.sales', [
        'from' => now()->addDay()->toDateString(),
        'to' => now()->toDateString(),
    ]))->assertSessionHasErrors('from');

    $this->actingAs($customer)->get(route('admin.reports.sales'))->assertForbidden();
    $this->actingAs($customer)->get(route('admin.reports.sales.print'))->assertForbidden();
    $this->actingAs($customer)->get(route('admin.reports.sales.export'))->assertForbidden();
});

test('admins can run bulk actions on orders', function () {
    $admin = experienceAdmin();
    $customer = User::factory()->create();
    $product = Product::factory()->create(['price' => 20, 'stock' => 10, 'is_featured' => false]);

    $this->actingAs($customer)->post(route('cart.add', $product), ['quantity' => 2]);
    $this->post(route('checkout.store'), experienceCheckoutPayload())->assertRedirect();
    $this->post(route('cart.add', $product), ['quantity' => 1]);
    $this->post(route('checkout.store'), experienceCheckoutPayload())->assertRedirect();

    $orders = Order::query()->orderBy('id')->get();
    expect($orders)->toHaveCount(2)
        ->and($product->fresh()->stock)->toBe(7);

    $this->actingAs($admin)->post(route('admin.orders.bulk'), [
        'action' => 'shipped',
        'ids' => $orders->pluck('id')->all(),
    ])->assertSessionHas('success', '2 order(s) updated.');

    expect($orders[0]->fresh()->status)->toBe('shipped')
        ->and($orders[1]->fresh()->status)->toBe('shipped')
        ->and($orders[0]->fresh()->statusHistories()->where('status', 'shipped')->exists())->toBeTrue();

    $this->post(route('admin.orders.bulk'), [
        'action' => 'cancelled',
        'ids' => $orders->pluck('id')->all(),
    ])->assertSessionHas('success', '2 order(s) updated.');

    expect($orders[0]->fresh()->status)->toBe('cancelled')
        ->and($orders[1]->fresh()->status)->toBe('cancelled')
        ->and($product->fresh()->stock)->toBe(10);

    $this->post(route('admin.orders.bulk'), ['action' => 'shipped', 'ids' => []])
        ->assertSessionHasErrors('ids');
    $this->post(route('admin.orders.bulk'), ['action' => 'invalid', 'ids' => [$orders[0]->id]])
        ->assertSessionHasErrors('action');

    $this->actingAs($customer)->post(route('admin.orders.bulk'), [
        'action' => 'delivered',
        'ids' => [$orders[0]->id],
    ])->assertForbidden();
});

test('admins can run bulk actions on products', function () {
    $admin = experienceAdmin();
    $customer = User::factory()->create();
    $first = Product::factory()->create(['name' => 'Bulk Product One', 'is_featured' => false]);
    $second = Product::factory()->create(['name' => 'Bulk Product Two', 'is_featured' => false]);
    $third = Product::factory()->create(['name' => 'Bulk Product Three', 'is_featured' => false]);

    $this->actingAs($admin)->post(route('admin.products.bulk'), [
        'action' => 'feature',
        'ids' => [$first->id, $second->id],
    ])->assertSessionHas('success', '2 product(s) updated.');

    expect($first->fresh()->is_featured)->toBeTrue()
        ->and($second->fresh()->is_featured)->toBeTrue()
        ->and($third->fresh()->is_featured)->toBeFalse();

    $this->post(route('admin.products.bulk'), [
        'action' => 'unfeature',
        'ids' => [$first->id],
    ])->assertSessionHas('success', '1 product(s) updated.');
    expect($first->fresh()->is_featured)->toBeFalse();

    $this->post(route('admin.products.bulk'), [
        'action' => 'delete',
        'ids' => [$second->id, $third->id],
    ])->assertSessionHas('success', '2 product(s) deleted.');

    expect(Product::query()->find($second->id))->toBeNull()
        ->and(Product::query()->find($third->id))->toBeNull()
        ->and(Product::query()->find($first->id))->not->toBeNull();

    $this->post(route('admin.products.bulk'), ['action' => 'feature', 'ids' => []])
        ->assertSessionHasErrors('ids');

    $this->actingAs($customer)->post(route('admin.products.bulk'), [
        'action' => 'feature',
        'ids' => [$first->id],
    ])->assertForbidden();
});

test('stripe checkout redirects to Stripe and marks the order paid on return', function () {
    config()->set('services.stripe.secret', 'sk_test_123');
    config()->set('services.stripe.currency', 'USD');
    Http::fake(function ($request) {
        if (str_ends_with($request->url(), '/v1/checkout/sessions')) {
            return Http::response([
                'id' => 'cs_test_123',
                'url' => 'https://checkout.stripe.test/pay/cs_test_123',
            ], 200);
        }

        $orderId = (string) Order::query()->latest('id')->value('id');

        return Http::response([
            'id' => 'cs_test_123',
            'payment_status' => 'paid',
            'amount_total' => 3000,
            'currency' => 'usd',
            'metadata' => ['order_id' => $orderId],
        ], 200);
    });

    $user = User::factory()->create();
    $product = Product::factory()->create(['price' => 30, 'stock' => 4, 'is_featured' => false]);

    $this->actingAs($user)->post(route('cart.add', $product), ['quantity' => 1]);

    $this->get(route('checkout.index'))
        ->assertOk()
        ->assertSee('Stripe (card)');

    $this->post(route('checkout.store'), experienceCheckoutPayload('stripe'))
        ->assertRedirect('https://checkout.stripe.test/pay/cs_test_123');

    $order = Order::query()->sole();

    expect($order->payment_method)->toBe('stripe')
        ->and($order->stripe_session_id)->toBe('cs_test_123')
        ->and($order->payment_status)->toBe('pending')
        ->and($order->status)->toBe('placed')
        ->and($product->fresh()->stock)->toBe(3);

    $this->get(route('payment.stripe.return', ['session_id' => 'cs_test_123']))
        ->assertRedirect(route('checkout.success', $order))
        ->assertSessionHas('success');

    expect($order->fresh()->payment_status)->toBe('paid')
        ->and($order->fresh()->status)->toBe('processing')
        ->and(app(CartService::class)->items())->toBe([]);

    $this->get(route('payment.stripe.cancel', $order))
        ->assertRedirect(route('cart.index'));

    expect($order->fresh()->payment_status)->toBe('paid')
        ->and($order->fresh()->status)->toBe('processing');
});

test('stripe return rejects a mismatched amount and restores stock', function () {
    config()->set('services.stripe.secret', 'sk_test_123');
    config()->set('services.stripe.currency', 'USD');
    Http::fake(function ($request) {
        if (str_ends_with($request->url(), '/v1/checkout/sessions')) {
            return Http::response([
                'id' => 'cs_test_fail',
                'url' => 'https://checkout.stripe.test/pay/cs_test_fail',
            ], 200);
        }

        $orderId = (string) Order::query()->latest('id')->value('id');

        return Http::response([
            'id' => 'cs_test_fail',
            'payment_status' => 'paid',
            'amount_total' => 100,
            'currency' => 'usd',
            'metadata' => ['order_id' => $orderId],
        ], 200);
    });

    $user = User::factory()->create();
    $product = Product::factory()->create(['price' => 30, 'stock' => 4, 'is_featured' => false]);

    $this->actingAs($user)->post(route('cart.add', $product), ['quantity' => 1]);
    $this->post(route('checkout.store'), experienceCheckoutPayload('stripe'))->assertRedirect();

    $order = Order::query()->sole();

    $this->get(route('payment.stripe.return', ['session_id' => 'cs_test_fail']))
        ->assertRedirect(route('checkout.index'))
        ->assertSessionHas('error', 'Payment was not completed.');

    expect($order->fresh()->payment_status)->toBe('failed')
        ->and($order->fresh()->status)->toBe('cancelled')
        ->and($product->fresh()->stock)->toBe(4);
});

test('stripe webhook verifies signatures and marks the order paid', function () {
    config()->set('services.stripe.secret', 'sk_test_123');
    config()->set('services.stripe.webhook_secret', 'whsec_test_123');
    config()->set('services.stripe.currency', 'USD');
    Http::fake([
        'https://api.stripe.com/v1/checkout/sessions' => Http::response([
            'id' => 'cs_test_hook',
            'url' => 'https://checkout.stripe.test/pay/cs_test_hook',
        ], 200),
    ]);

    $user = User::factory()->create();
    $product = Product::factory()->create(['price' => 30, 'stock' => 4, 'is_featured' => false]);

    $this->actingAs($user)->post(route('cart.add', $product), ['quantity' => 1]);
    $this->post(route('checkout.store'), experienceCheckoutPayload('stripe'))->assertRedirect();

    $order = Order::query()->sole();
    $payload = json_encode([
        'id' => 'evt_test_1',
        'type' => 'checkout.session.completed',
        'data' => [
            'object' => [
                'id' => 'cs_test_hook',
                'payment_status' => 'paid',
                'amount_total' => 3000,
                'currency' => 'usd',
                'metadata' => ['order_id' => (string) $order->id],
            ],
        ],
    ]);
    $timestamp = time();
    $badSignature = hash_hmac('sha256', $timestamp.'.'.$payload, 'wrong-secret');

    $this->call('POST', route('payment.stripe.webhook'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_STRIPE_SIGNATURE' => 't='.$timestamp.',v1='.$badSignature,
    ], $payload)->assertStatus(400);

    expect($order->fresh()->payment_status)->toBe('pending');

    $signature = hash_hmac('sha256', $timestamp.'.'.$payload, 'whsec_test_123');

    $this->call('POST', route('payment.stripe.webhook'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_STRIPE_SIGNATURE' => 't='.$timestamp.',v1='.$signature,
    ], $payload)->assertOk()->assertJson(['received' => true]);

    expect($order->fresh()->payment_status)->toBe('paid')
        ->and($order->fresh()->status)->toBe('processing');
});

test('stripe cancel marks a pending order failed and restores stock', function () {
    config()->set('services.stripe.secret', 'sk_test_123');
    config()->set('services.stripe.currency', 'USD');
    Http::fake([
        'https://api.stripe.com/v1/checkout/sessions' => Http::response([
            'id' => 'cs_test_cancel',
            'url' => 'https://checkout.stripe.test/pay/cs_test_cancel',
        ], 200),
    ]);

    $user = User::factory()->create();
    $product = Product::factory()->create(['price' => 30, 'stock' => 4, 'is_featured' => false]);

    $this->actingAs($user)->post(route('cart.add', $product), ['quantity' => 1]);
    $this->post(route('checkout.store'), experienceCheckoutPayload('stripe'))->assertRedirect();

    $order = Order::query()->sole();

    $this->get(route('payment.stripe.cancel', $order))
        ->assertRedirect(route('cart.index'))
        ->assertSessionHas('error', 'Payment cancelled.');

    expect($order->fresh()->payment_status)->toBe('failed')
        ->and($order->fresh()->status)->toBe('cancelled')
        ->and($product->fresh()->stock)->toBe(4);
});

test('stripe runs in test mode when keys are not configured and is blocked in production', function () {
    config()->set('services.stripe.secret', null);

    $user = User::factory()->create();
    $product = Product::factory()->create(['price' => 20, 'stock' => 5, 'is_featured' => false]);

    $this->actingAs($user)->post(route('cart.add', $product), ['quantity' => 1]);
    $this->post(route('checkout.store'), experienceCheckoutPayload('stripe'))
        ->assertRedirect(route('checkout.success', Order::query()->sole()));

    expect(Order::query()->sole()->payment_status)->toBe('paid')
        ->and($product->fresh()->stock)->toBe(4);

    $this->withoutMiddleware(PreventRequestForgery::class);
    $this->app['env'] = 'production';

    $this->actingAs($user)->post(route('cart.add', $product), ['quantity' => 1]);
    $this->post(route('checkout.store'), experienceCheckoutPayload('stripe'))
        ->assertSessionHas('error');

    expect(Order::count())->toBe(1)
        ->and($product->fresh()->stock)->toBe(4);
});
