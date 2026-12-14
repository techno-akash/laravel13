<?php

use App\Mail\NewOrderAlert;
use App\Mail\OrderCancelledMail;
use App\Mail\OrderDeliveredMail;
use App\Mail\OrderPlacedMail;
use App\Mail\OrderShippedMail;
use App\Mail\PaymentFailedMail;
use App\Mail\PaymentReceivedMail;
use App\Mail\TestEmail;
use App\Mail\WelcomeMail;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\MailSettings;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

function makeEmailTestOrder(array $overrides = []): Order
{
    $order = Order::create(array_merge([
        'name' => 'Asha Patel',
        'email' => 'asha@yopmail.com',
        'phone' => '9876543210',
        'address' => '12 Market Road',
        'payment_method' => 'paypal',
        'payment_status' => 'pending',
        'status' => 'placed',
        'subtotal' => 50,
        'discount' => 0,
        'total' => 50,
    ], $overrides));

    $order->items()->create([
        'product_name' => 'Trail Camera',
        'price' => 50,
        'quantity' => 1,
        'subtotal' => 50,
    ]);

    return $order;
}

function emailTestAdmin(): User
{
    $admin = User::factory()->create(['name' => 'Ops Admin', 'email' => 'ops@yopmail.com']);
    $admin->forceFill(['is_admin' => true])->save();

    return $admin;
}

test('registration queues a welcome email', function () {
    Mail::fake();

    $this->post('/register', [
        'name' => 'John Doe',
        'email' => 'john@yopmail.com',
        'mobile' => '9876543210',
        'password' => 'secret123',
        'password_confirmation' => 'secret123',
    ])->assertRedirect(route('home'));

    Mail::assertQueued(WelcomeMail::class, 'john@yopmail.com');
});

test('checkout queues the customer receipt and admin order alert', function () {
    Mail::fake();

    Setting::put(MailSettings::ADMIN_RECIPIENTS, 'ops@yopmail.com');
    $customer = User::factory()->create(['email' => 'customer@yopmail.com']);
    $product = Product::factory()->create(['stock' => 5]);

    $this->actingAs($customer)->post(route('cart.add', $product))->assertRedirect();

    $this->post(route('checkout.store'), [
        'name' => 'Customer Example',
        'email' => $customer->email,
        'phone' => '9876543210',
        'address' => '10 Main Street',
        'payment_method' => 'cod',
    ])->assertRedirect();

    Mail::assertQueued(OrderPlacedMail::class, $customer->email);
    Mail::assertQueued(NewOrderAlert::class, 'ops@yopmail.com');
});

test('disabling customer emails keeps admin order alerts', function () {
    Mail::fake();
    Setting::put(MailSettings::CUSTOMER_ENABLED, '0');
    Setting::put(MailSettings::ADMIN_RECIPIENTS, 'ops@yopmail.com');

    $customer = User::factory()->create();
    $product = Product::factory()->create(['stock' => 5]);

    $this->actingAs($customer)->post(route('cart.add', $product))->assertRedirect();
    $this->post(route('checkout.store'), [
        'name' => $customer->name,
        'email' => $customer->email,
        'phone' => '9876543210',
        'address' => '10 Main Street',
        'payment_method' => 'cod',
    ])->assertRedirect();

    Mail::assertNotQueued(OrderPlacedMail::class);
    Mail::assertQueued(NewOrderAlert::class, 'ops@yopmail.com');
});

test('disabling admin emails keeps customer order receipts', function () {
    Mail::fake();
    Setting::put(MailSettings::ADMIN_ENABLED, '0');

    $customer = User::factory()->create();
    $product = Product::factory()->create(['stock' => 5]);

    $this->actingAs($customer)->post(route('cart.add', $product))->assertRedirect();
    $this->post(route('checkout.store'), [
        'name' => $customer->name,
        'email' => $customer->email,
        'phone' => '9876543210',
        'address' => '10 Main Street',
        'payment_method' => 'cod',
    ])->assertRedirect();

    Mail::assertQueued(OrderPlacedMail::class, $customer->email);
    Mail::assertNotQueued(NewOrderAlert::class);
});

test('marking an order paid queues one payment receipt', function () {
    Mail::fake();
    $order = makeEmailTestOrder();

    $orders = app(OrderService::class);
    $orders->markPaid($order);
    $orders->markPaid($order->fresh());

    Mail::assertQueuedTimes(PaymentReceivedMail::class, 1);
    expect($order->fresh()->payment_status)->toBe('paid')
        ->and($order->fresh()->status)->toBe('processing');
});

test('marking a payment failed queues one failure email', function () {
    Mail::fake();
    $order = makeEmailTestOrder();

    $orders = app(OrderService::class);
    $orders->markPaymentFailed($order);
    $orders->markPaymentFailed($order->fresh());

    Mail::assertQueuedTimes(PaymentFailedMail::class, 1);
    expect($order->fresh()->payment_status)->toBe('failed');
});

test('fulfillment emails are queued only once per status transition', function () {
    Mail::fake();
    $order = makeEmailTestOrder(['status' => 'placed']);
    $orders = app(OrderService::class);

    $orders->updateFulfillment($order, ['status' => 'shipped', 'carrier' => 'DHL', 'tracking_number' => 'ABC123']);
    $orders->updateFulfillment($order->fresh(), ['status' => 'shipped', 'carrier' => 'DHL', 'tracking_number' => 'ABC123']);
    $orders->updateFulfillment($order->fresh(), ['status' => 'delivered']);
    $orders->updateFulfillment($order->fresh(), ['status' => 'cancelled']);

    Mail::assertQueuedTimes(OrderShippedMail::class, 1);
    Mail::assertQueuedTimes(OrderDeliveredMail::class, 1);
    Mail::assertQueuedTimes(OrderCancelledMail::class, 1);
});

test('admin can save email settings and send a test email', function () {
    Mail::fake();
    $admin = emailTestAdmin();

    $this->actingAs($admin)->put(route('admin.settings.update'), [
        'store_email' => 'orders@yopmail.com',
        'email_from_name' => 'Northline Orders',
        'order_notification_email' => 'ops@yopmail.com; admin@yopmail.com',
        'email_notifications_enabled' => '1',
        'email_admin_notifications_enabled' => '0',
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect(Setting::get(MailSettings::STORE_EMAIL))->toBe('orders@yopmail.com')
        ->and(Setting::get(MailSettings::FROM_NAME))->toBe('Northline Orders')
        ->and(Setting::get(MailSettings::ADMIN_RECIPIENTS))->toBe('ops@yopmail.com, admin@yopmail.com')
        ->and(Setting::get(MailSettings::CUSTOMER_ENABLED))->toBe('1')
        ->and(Setting::get(MailSettings::ADMIN_ENABLED))->toBe('0');

    $this->post(route('admin.settings.test-email'))
        ->assertRedirect()
        ->assertSessionHas('success');

    Mail::assertSent(TestEmail::class, 'orders@yopmail.com');
});

test('admin email settings reject invalid recipient addresses', function () {
    $admin = emailTestAdmin();

    $this->actingAs($admin)->put(route('admin.settings.update'), [
        'order_notification_email' => 'ops@yopmail.com, not-an-email',
    ])->assertSessionHasErrors('order_notification_email');

    expect(Setting::get(MailSettings::ADMIN_RECIPIENTS))->toBeNull();
});

test('order emails render the order and customer details', function () {
    $order = makeEmailTestOrder();

    $html = (new OrderPlacedMail($order))->render();

    expect($html)
        ->toContain('Asha Patel')
        ->toContain('Trail Camera')
        ->toContain('View Order')
        ->toContain('Order number');
});

test('all transactional email templates render without errors', function () {
    $order = makeEmailTestOrder([
        'status' => 'shipped',
        'payment_status' => 'paid',
        'carrier' => 'DHL',
        'tracking_number' => 'ABC123',
        'shipped_at' => now(),
        'delivered_at' => now(),
    ]);

    $mailables = [
        new OrderPlacedMail($order),
        new NewOrderAlert($order),
        new PaymentReceivedMail($order),
        new PaymentFailedMail($order),
        new OrderShippedMail($order),
        new OrderDeliveredMail($order),
        new OrderCancelledMail($order),
        new WelcomeMail(User::factory()->create(['name' => 'Asha Patel'])),
        new TestEmail('Ops Admin'),
    ];

    foreach ($mailables as $mailable) {
        expect($mailable->render())->toContain('Northline');
    }
});
