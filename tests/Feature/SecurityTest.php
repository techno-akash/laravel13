<?php

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('responses include baseline security headers', function () {
    $this->get('/')
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
        ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin')
        ->assertHeaderMissing('Strict-Transport-Security');
});

test('secure responses include strict transport security', function () {
    $this->get('https://localhost/')
        ->assertOk()
        ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
});

test('keyless paypal test mode cannot mark orders paid in production', function () {
    $this->withoutMiddleware(PreventRequestForgery::class);
    $this->app['env'] = 'production';
    config()->set('services.paypal.client_id', null);
    config()->set('services.paypal.secret', null);

    $user = User::factory()->create();
    $product = Product::factory()->create(['price' => 30, 'stock' => 5]);

    $this->actingAs($user)->post(route('cart.add', $product), ['quantity' => 1]);

    $this->post(route('checkout.store'), [
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'phone' => '9876543210',
        'address' => '1 Main Street',
        'payment_method' => 'paypal',
    ])->assertSessionHas('error');

    expect(Order::count())->toBe(0)
        ->and($product->fresh()->stock)->toBe(5);
});

test('registration regenerates the session id', function () {
    $this->startSession();
    $previousSessionId = session()->getId();

    $this->post('/register', [
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'mobile' => '9876543210',
        'password' => 'secret123',
        'password_confirmation' => 'secret123',
    ])->assertRedirect(route('home'));

    expect(session()->getId())->not->toBe($previousSessionId);
});

test('coupon attempts are rate limited', function () {
    foreach (range(1, 10) as $ignored) {
        $this->post(route('cart.coupon'), ['code' => 'INVALID'])->assertRedirect();
    }

    $this->post(route('cart.coupon'), ['code' => 'INVALID'])->assertStatus(429);
});

test('review submissions are rate limited', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create();

    foreach (range(1, 10) as $ignored) {
        $this->actingAs($user)
            ->post(route('products.reviews.store', $product), [])
            ->assertRedirect();
    }

    $this->actingAs($user)
        ->post(route('products.reviews.store', $product), [])
        ->assertStatus(429);
});
