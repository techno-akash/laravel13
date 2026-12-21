<?php

use App\Models\Attribute;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('home page shows products and featured section', function () {
    Product::factory()->create(['name' => 'Gadget X', 'is_featured' => true]);

    $this->get('/')
        ->assertOk()
        ->assertSee('Gadget X')
        ->assertSee('Featured products');
});

test('search filters products by name', function () {
    Product::factory()->create(['name' => 'Alpha Widget', 'is_featured' => false]);
    Product::factory()->create(['name' => 'Beta Gadget', 'is_featured' => false]);

    $this->get('/?q=Alpha')
        ->assertSee('Alpha Widget')
        ->assertDontSee('Beta Gadget');
});

test('category browsing filters the product grid and combines with search', function () {
    $audio = Category::factory()->create(['name' => 'Audio', 'slug' => 'audio']);
    $desk = Category::factory()->create(['name' => 'Desk Setup', 'slug' => 'desk-setup']);
    Product::factory()->for($audio)->create(['name' => 'Wireless Headphones', 'description' => 'Bluetooth']);
    Product::factory()->for($audio)->create(['name' => 'Portable Speaker', 'description' => 'Travel audio']);
    Product::factory()->for($desk)->create(['name' => 'Desk Lamp', 'description' => 'Bluetooth light', 'is_featured' => true]);

    $this->get(route('home', ['category' => 'audio']))
        ->assertOk()->assertSee('Wireless Headphones')->assertSee('Portable Speaker')->assertDontSee('Desk Lamp');

    $this->get(route('home', ['category' => 'audio', 'q' => 'Bluetooth']))
        ->assertOk()->assertSee('Wireless Headphones')->assertDontSee('Portable Speaker')->assertDontSee('Desk Lamp');

    $this->get(route('home', ['category' => 'missing']))->assertNotFound();
});

test('live search shows the matching product with its primary photo, price and product link', function () {
    $product = Product::factory()->create(['name' => 'Wireless Headphones', 'type' => 'variable', 'price' => 89]);
    $product->images()->create(['path' => 'products/side.jpg', 'position' => 0]);
    $product->images()->create(['path' => 'products/primary.jpg', 'position' => 1, 'is_primary' => true]);
    Product::factory()->create(['name' => 'USB Charger', 'description' => 'Charging adapter']);

    $this->get(route('products.search.suggestions', ['q' => 'headphones']))
        ->assertOk()
        ->assertSee('Wireless Headphones')
        ->assertSee(asset('storage/products/primary.jpg'))
        ->assertSee('From $89.00')
        ->assertSee(route('products.show', $product))
        ->assertDontSee('side.jpg')
        ->assertDontSee('USB Charger');
});

test('live search shows an empty state for a query with no matching products', function () {
    $this->get(route('products.search.suggestions', ['q' => 'unmatched product']))
        ->assertOk()
        ->assertSee('No products found.');
});

test('product detail page can be viewed', function () {
    $product = Product::factory()->create(['stock' => 4]);

    $this->get(route('products.show', $product))
        ->assertOk()
        ->assertSee($product->name);
});

test('storefront strikes through the original price while charging the selling price', function () {
    $product = Product::factory()->create(['type' => 'simple', 'price' => 20, 'compare_at_price' => 32, 'stock' => 3]);

    $this->get(route('products.show', $product))->assertOk()->assertSee('<del class="original-price">$32.00</del>', false);
    $this->get(route('home'))->assertOk()->assertSee('<del class="original-price">$32.00</del>', false);
    $this->post(route('cart.add', $product))->assertRedirect();
    $this->get(route('cart.index'))->assertSee('$20.00')->assertDontSee('$32.00');
});

test('a delivered customer can publish and update one product review', function () {
    $customer = User::factory()->create(['name' => 'Riya Shah']);
    $product = Product::factory()->create(['type' => 'simple', 'stock' => 5]);
    $route = route('products.reviews.store', $product);

    $this->actingAs($customer)->post($route, ['rating' => 5, 'comment' => 'Great product.'])->assertForbidden();
    $this->post(route('cart.add', $product))->assertRedirect();
    $this->post(route('checkout.store'), [
        'name' => 'Riya Shah', 'email' => $customer->email, 'phone' => '9876543210',
        'address' => '1 Main Street', 'payment_method' => 'cod',
    ])->assertRedirect();
    $this->post($route, ['rating' => 5, 'comment' => 'Great product.'])->assertForbidden();
    $customer->orders()->sole()->update(['status' => 'delivered']);

    $this->post($route, ['rating' => 6, 'comment' => 'Great product.'])->assertSessionHasErrors('rating');
    $this->post($route, ['rating' => 5, 'comment' => 'Great product.'])->assertRedirect(route('products.show', $product).'#reviews');
    $this->post($route, ['rating' => 4, 'comment' => 'Comfortable and well made.'])->assertRedirect();
    $review = $product->reviews()->sole();

    $this->assertDatabaseHas('product_reviews', ['id' => $review->id, 'user_id' => $customer->id, 'rating' => 4]);
    $this->get(route('products.show', $product))->assertOk()->assertSee('4.0 / 5')->assertSee('Comfortable and well made.');
    $this->actingAs(User::factory()->create())
        ->delete(route('products.reviews.destroy', [$product, $review]))->assertForbidden();
    $this->actingAs($customer)
        ->delete(route('products.reviews.destroy', [$product, $review]))->assertRedirect();
    $this->assertModelMissing($review);
});

test('product page shows attribute options and clickable gallery thumbnails', function () {
    $product = Product::factory()->create();
    $product->images()->create(['path' => 'products/a.jpg', 'position' => 0, 'is_primary' => true]);
    $product->images()->create(['path' => 'products/b.jpg', 'position' => 1, 'is_primary' => false]);

    $attribute = Attribute::create(['name' => 'Color', 'slug' => 'color', 'type' => 'color']);
    $value = $attribute->values()->create(['value' => 'Blue', 'hex' => '#1d4ed8', 'position' => 0]);
    $product->attributeValues()->attach($value->id);

    $this->get(route('products.show', $product))
        ->assertOk()
        ->assertSee('Color')
        ->assertSee('Blue')
        ->assertSee('gallery-item', false)
        ->assertSee('data-src', false);
});

test('a product without a gallery can display the selected variation image', function () {
    $product = Product::factory()->create(['type' => 'variable', 'stock' => 3]);
    $color = Attribute::create(['name' => 'Color', 'slug' => 'color', 'type' => 'text']);
    $blue = $color->values()->create(['value' => 'Blue']);
    $product->attributeValues()->attach($blue);
    $product->variations()->create(['price' => 15, 'stock' => 3, 'image_path' => 'variations/blue.png'])
        ->attributeValues()->attach($blue);

    $this->get(route('products.show', $product))
        ->assertOk()
        ->assertSee('id="main-image"', false)
        ->assertSee('id="main-image-placeholder"', false)
        ->assertSee('blue.png');
});

test('a variable product without variations does not offer a cart form', function () {
    $product = Product::factory()->create(['type' => 'variable', 'stock' => 0]);

    $this->get(route('products.show', $product))
        ->assertOk()
        ->assertSee('Out of stock')
        ->assertDontSee(route('cart.add', $product));
});

test('storefront hides options without a variation and shows fixed attributes as specifications', function () {
    $product = Product::factory()->create(['type' => 'variable', 'stock' => 1]);
    $color = Attribute::create(['name' => 'Color', 'slug' => 'color', 'type' => 'color']);
    $black = $color->values()->create(['value' => 'Black', 'hex' => '#000000']);
    $blue = $color->values()->create(['value' => 'Unlisted Blue', 'hex' => '#0000ff']);
    $brand = Attribute::create(['name' => 'Brand', 'slug' => 'brand', 'type' => 'text']);
    $brandValue = $brand->values()->create(['value' => 'boAt']);
    $product->attributeValues()->attach([$black->id, $blue->id, $brandValue->id]);
    $product->variations()->create(['price' => 99, 'stock' => 1])
        ->attributeValues()->attach([$black->id, $brandValue->id]);

    $this->get(route('products.show', $product))
        ->assertOk()
        ->assertSee('<dt>Brand</dt>', false)
        ->assertSeeText('boAt')
        ->assertSeeText('Black')
        ->assertDontSeeText('Unlisted Blue')
        ->assertDontSee('<input type="radio"', false)
        ->assertSeeText('$99.00');
});

test('a product can be added to the cart', function () {
    $product = Product::factory()->create(['stock' => 5]);

    $this->post(route('cart.add', $product), ['quantity' => 2])
        ->assertRedirect();

    $this->get(route('cart.index'))->assertSee($product->name);
});

test('a valid coupon reduces the cart total', function () {
    $product = Product::factory()->create(['price' => 100, 'stock' => 5]);
    Coupon::factory()->create(['code' => 'SAVE10', 'type' => 'fixed', 'value' => 10, 'min_total' => 0]);

    $this->post(route('cart.add', $product), ['quantity' => 1]);
    $this->post(route('cart.coupon'), ['code' => 'SAVE10'])->assertSessionHasNoErrors();

    $this->get(route('cart.index'))
        ->assertSee('SAVE10')
        ->assertSee('-$10.00');
});

test('guests can view checkout with items in their cart', function () {
    $product = Product::factory()->create(['name' => 'Guest Checkout Item', 'stock' => 4]);

    $this->post(route('cart.add', $product), ['quantity' => 1]);
    $this->get('/checkout')
        ->assertOk()
        ->assertSee('Guest Checkout Item')
        ->assertSee('Place order');
});

test('cart and checkout show product photos and prefer the selected variation photo', function () {
    $user = User::factory()->create();
    $charger = Product::factory()->create(['name' => 'USB Charger', 'stock' => 4]);
    $charger->images()->create(['path' => 'products/charger.jpg', 'is_primary' => true]);
    $headphones = Product::factory()->create(['name' => 'Headphones', 'type' => 'variable', 'stock' => 3]);
    $headphones->images()->create(['path' => 'products/headphones.jpg', 'is_primary' => true]);
    $variation = $headphones->variations()->create(['price' => 15, 'stock' => 3, 'image_path' => 'variations/blue-headphones.jpg']);

    $this->actingAs($user)
        ->post(route('cart.add', $charger), ['quantity' => 1])->assertRedirect();
    $this->post(route('cart.add', $headphones), ['quantity' => 2, 'variation_id' => $variation->id])->assertRedirect();

    foreach (['cart.index', 'checkout.index'] as $page) {
        $this->get(route($page))
            ->assertOk()
            ->assertSee(asset('storage/products/charger.jpg'))
            ->assertSee(asset('storage/variations/blue-headphones.jpg'))
            ->assertDontSee(asset('storage/products/headphones.jpg'));
    }
});

test('a variable product can be ordered with a chosen variation', function () {
    $product = Product::factory()->create(['type' => 'variable', 'price' => 10, 'stock' => 5]);
    $attribute = Attribute::create(['name' => 'Color', 'slug' => 'color', 'type' => 'text']);
    $value = $attribute->values()->create(['value' => 'Red', 'position' => 0]);
    $variation = $product->variations()->create(['price' => 15, 'stock' => 3]);
    $variation->attributeValues()->attach($value->id);
    $product->attributeValues()->attach($value->id);

    $user = User::factory()->create();

    $this->actingAs($user)->post(route('cart.add', $product), [
        'quantity' => 1,
        'variation_id' => $variation->id,
    ])->assertRedirect();

    $this->post(route('checkout.store'), [
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'phone' => '9876543210',
        'address' => '1 Main Street',
        'payment_method' => 'cod',
    ])->assertRedirect();

    $this->assertDatabaseHas('orders', ['user_id' => $user->id, 'total' => 15]);
    $this->assertDatabaseHas('order_items', [
        'product_variation_id' => $variation->id,
        'variation_label' => 'Red',
        'price' => 15,
    ]);

    expect($variation->fresh()->stock)->toBe(2);
});

test('a customer can place a cash on delivery order', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['price' => 50, 'stock' => 5]);

    $this->actingAs($user)->post(route('cart.add', $product), ['quantity' => 2]);

    $this->post(route('checkout.store'), [
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'phone' => '9876543210',
        'address' => '1 Main Street',
        'payment_method' => 'cod',
    ])->assertRedirect();

    $this->assertDatabaseHas('orders', [
        'user_id' => $user->id,
        'payment_method' => 'cod',
        'payment_status' => 'pending',
        'total' => 100,
    ]);

    $this->assertDatabaseHas('order_items', [
        'product_id' => $product->id,
        'quantity' => 2,
    ]);

    expect(Product::find($product->id)->stock)->toBe(3);
});

test('paypal runs in test mode when keys are not configured', function () {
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
    ])->assertRedirect();

    $this->assertDatabaseHas('orders', [
        'payment_method' => 'paypal',
        'payment_status' => 'paid',
    ]);
});

test('a customer can view their own order tracking page', function () {
    $user = User::factory()->create();
    $order = Order::create([
        'user_id' => $user->id,
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'phone' => '9876543210',
        'address' => '1 Main Street',
        'payment_method' => 'cod',
        'payment_status' => 'pending',
        'status' => 'shipped',
        'subtotal' => 50,
        'discount' => 0,
        'total' => 50,
    ]);

    $this->actingAs($user)
        ->get(route('orders.show', $order))
        ->assertOk()
        ->assertSee('Order #'.$order->id)
        ->assertSee('Tracking');
});

test('a customer cannot view another customers order', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $order = Order::create([
        'user_id' => $owner->id,
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'phone' => '9876543210',
        'address' => '1 Main Street',
        'payment_method' => 'cod',
        'payment_status' => 'pending',
        'status' => 'placed',
        'subtotal' => 50,
        'discount' => 0,
        'total' => 50,
    ]);

    $this->actingAs($other)
        ->get(route('orders.show', $order))
        ->assertForbidden();
});

test('an admin can override the order total for testing', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['is_admin' => true])->save();
    $product = Product::factory()->create(['price' => 50, 'stock' => 5]);

    $this->actingAs($admin)->post(route('cart.add', $product), ['quantity' => 2]);

    $this->post(route('checkout.store'), [
        'name' => 'Admin Tester',
        'email' => 'admin@example.com',
        'phone' => '9876543210',
        'address' => '1 Main Street',
        'payment_method' => 'cod',
        'custom_total' => 0,
    ])->assertRedirect();

    $this->assertDatabaseHas('orders', [
        'user_id' => $admin->id,
        'total' => 0,
    ]);
});

test('a non-admin cannot override the order total', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['price' => 50, 'stock' => 5]);

    $this->actingAs($user)->post(route('cart.add', $product), ['quantity' => 2]);

    $this->post(route('checkout.store'), [
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'phone' => '9876543210',
        'address' => '1 Main Street',
        'payment_method' => 'cod',
        'custom_total' => 0,
    ])->assertRedirect();

    $this->assertDatabaseHas('orders', [
        'user_id' => $user->id,
        'total' => 100,
    ]);
});
