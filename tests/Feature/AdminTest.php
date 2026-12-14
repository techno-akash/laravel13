<?php

use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\ContentPage;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function adminUser(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['is_admin' => true])->save();

    return $admin;
}

test('admin can view the dashboard', function () {
    $this->actingAs(adminUser())->get('/admin')->assertOk();
});

test('admin can view the create product form', function () {
    $this->actingAs(adminUser())
        ->get(route('admin.products.create'))
        ->assertOk()
        ->assertSee('Upload Images')
        ->assertSee('image-preview');
});

test('admin can create a product', function () {
    $this->actingAs(adminUser())
        ->post(route('admin.products.store'), [
            'name' => 'New Product',
            'description' => 'A great product',
            'price' => 25.50,
            'stock' => 10,
            'type' => 'simple',
            'is_featured' => 1,
        ])
        ->assertRedirect(route('admin.products.index'));

    $this->assertDatabaseHas('products', [
        'name' => 'New Product',
        'is_featured' => true,
    ]);
});

test('admin can create a coupon and the code is uppercased', function () {
    $this->actingAs(adminUser())
        ->post(route('admin.coupons.store'), [
            'code' => 'promo5',
            'type' => 'fixed',
            'value' => 5,
            'min_total' => 0,
            'is_active' => 1,
        ])
        ->assertRedirect(route('admin.coupons.index'));

    $this->assertDatabaseHas('coupons', ['code' => 'PROMO5']);
});

test('admin can set an original price higher than the selling price', function () {
    $details = ['name' => 'Sale item', 'price' => 20, 'stock' => 2, 'type' => 'simple'];

    $this->actingAs(adminUser())->post(route('admin.products.store'), $details + ['compare_at_price' => '20.00'])
        ->assertSessionHasErrors('compare_at_price');
    $this->post(route('admin.products.store'), $details + ['compare_at_price' => '30.00'])
        ->assertRedirect(route('admin.products.index'));

    $this->assertDatabaseHas('products', ['slug' => 'sale-item', 'price' => 20, 'compare_at_price' => 30]);
});

test('admin can reorder product images so the first becomes main', function () {
    $product = Product::factory()->create();
    $first = $product->images()->create(['path' => 'products/a.jpg', 'position' => 0, 'is_primary' => true]);
    $second = $product->images()->create(['path' => 'products/b.jpg', 'position' => 1, 'is_primary' => false]);

    $this->actingAs(adminUser())
        ->post(route('admin.products.images.reorder', $product), ['order' => [$second->id, $first->id]])
        ->assertRedirect();

    expect($second->fresh()->position)->toBe(0)
        ->and($second->fresh()->is_primary)->toBeTrue()
        ->and($first->fresh()->position)->toBe(1)
        ->and($first->fresh()->is_primary)->toBeFalse();
});

test('admin can remove a product image', function () {
    $product = Product::factory()->create();
    $image = $product->images()->create(['path' => 'products/c.jpg', 'position' => 0, 'is_primary' => true]);

    $this->actingAs(adminUser())
        ->delete(route('admin.products.images.destroy', [$product, $image]))
        ->assertRedirect();

    $this->assertDatabaseMissing('product_images', ['id' => $image->id]);
});

test('admin can create an attribute with options', function () {
    $this->actingAs(adminUser())
        ->post(route('admin.attributes.store'), [
            'name' => 'Color',
            'type' => 'color',
            'options' => [
                ['value' => 'Red', 'hex' => '#ff0000'],
                ['value' => 'Blue', 'hex' => '#0000ff'],
            ],
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('attributes', ['slug' => 'color', 'type' => 'color']);
    expect(AttributeValue::query()->count())->toBe(2);
});

test('admin can assign attribute options to a product', function () {
    $attribute = Attribute::create(['name' => 'Size', 'slug' => 'size', 'type' => 'text']);
    $value = $attribute->values()->create(['value' => 'M', 'position' => 0]);

    $this->actingAs(adminUser())
        ->post(route('admin.products.store'), [
            'name' => 'Test Shirt',
            'price' => 20,
            'stock' => 5,
            'type' => 'simple',
            'attribute_values' => [$value->id],
        ])
        ->assertRedirect();

    $product = Product::query()->where('name', 'Test Shirt')->firstOrFail();

    expect($product->attributeValues->pluck('id')->all())->toContain($value->id);
});

test('admin can create a variable product with variations', function () {
    $color = Attribute::create(['name' => 'Color', 'slug' => 'color', 'type' => 'color']);
    $black = $color->values()->create(['value' => 'Black', 'hex' => '#111111', 'position' => 0]);
    $blue = $color->values()->create(['value' => 'Blue', 'hex' => '#0000ff', 'position' => 1]);

    $this->actingAs(adminUser())
        ->post(route('admin.products.store'), [
            'name' => 'Variable Tee',
            'price' => 20,
            'stock' => 10,
            'type' => 'variable',
            'attribute_values' => [$black->id, $blue->id],
            'variations' => [
                ['price' => 20, 'compare_at_price' => 28, 'stock' => 5, 'attribute_value_ids' => [$black->id]],
                ['price' => 25, 'compare_at_price' => 50, 'stock' => 3, 'attribute_value_ids' => [$blue->id]],
            ],
        ])
        ->assertRedirect();

    $product = Product::query()->where('name', 'Variable Tee')->firstOrFail();

    expect($product->type)->toBe('variable')
        ->and($product->variations()->count())->toBe(2)
        ->and((float) $product->price)->toBe(20.0)
        ->and($product->originalPrice())->toBe(28.0)
        ->and($product->stock)->toBe(8);
});

test('editing a variable product saves multiple new combinations alongside its existing variation', function () {
    $product = Product::factory()->create(['name' => 'Variable Tee', 'slug' => 'variable-tee', 'type' => 'variable']);
    $color = Attribute::create(['name' => 'Color', 'slug' => 'color', 'type' => 'text']);
    $black = $color->values()->create(['value' => 'Black']);
    $blue = $color->values()->create(['value' => 'Blue']);
    $red = $color->values()->create(['value' => 'Red']);
    $brand = Attribute::create(['name' => 'Brand', 'slug' => 'brand', 'type' => 'text']);
    $brandValue = $brand->values()->create(['value' => 'Acme']);
    $product->attributeValues()->attach([$black->id, $brandValue->id]);
    $existing = $product->variations()->create(['sku' => 'TEE-BLACK', 'price' => 20, 'stock' => 2]);
    $existing->attributeValues()->attach([$black->id, $brandValue->id]);

    $this->actingAs(adminUser())->put(route('admin.products.update', $product), [
        'name' => $product->name,
        'type' => 'variable',
        'price' => 20,
        'stock' => 2,
        'attribute_values' => [$black->id, $blue->id, $red->id, $brandValue->id],
        'variations' => [
            ['id' => $existing->id, 'sku' => 'TEE-BLACK', 'price' => 20, 'stock' => 2, 'attribute_value_ids' => [$black->id, $brandValue->id]],
            ['id' => '', 'sku' => 'TEE-BLUE', 'price' => 22, 'stock' => 3, 'attribute_value_ids' => [$blue->id, $brandValue->id]],
            ['id' => '', 'sku' => 'TEE-RED', 'price' => 24, 'stock' => 4, 'attribute_value_ids' => [$red->id, $brandValue->id]],
        ],
    ])->assertRedirect(route('admin.products.index'));

    $this->assertDatabaseHas('product_variations', ['id' => $existing->id, 'product_id' => $product->id, 'sku' => 'TEE-BLACK']);
    $saved = $product->variations()->with('attributeValues')->get()->keyBy('sku');
    expect($saved)->toHaveCount(3)
        ->and($saved['TEE-BLUE']->attributeValues->modelKeys())->toEqualCanonicalizing([$blue->id, $brandValue->id])
        ->and($saved['TEE-RED']->attributeValues->modelKeys())->toEqualCanonicalizing([$red->id, $brandValue->id]);
    $this->assertDatabaseHas('products', ['id' => $product->id, 'price' => 20, 'stock' => 9]);
});

test('saving without attribute options clears the assignments and their variations', function () {
    Storage::fake('public')->put('variations/red.jpg', 'image');
    $product = Product::factory()->create(['type' => 'variable', 'stock' => 5]);
    $color = Attribute::create(['name' => 'Color', 'slug' => 'color', 'type' => 'text']);
    $red = $color->values()->create(['value' => 'Red']);
    $product->attributeValues()->attach($red);
    $variation = $product->variations()->create(['price' => 20, 'stock' => 5, 'image_path' => 'variations/red.jpg']);
    $variation->attributeValues()->attach($red);

    $this->actingAs(adminUser())
        ->put(route('admin.products.update', $product), ['name' => $product->name, 'type' => 'variable', 'price' => 20, 'stock' => 5])
        ->assertRedirect(route('admin.products.index'));

    $this->assertDatabaseMissing('product_attribute_value', ['product_id' => $product->id]);
    $this->assertModelMissing($variation);
    $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 0]);
    Storage::disk('public')->assertMissing('variations/red.jpg');
});

test('admin can upload replace and remove a variation image without changing the variation id', function () {
    Storage::fake('public');
    $product = Product::factory()->create(['type' => 'variable']);
    $color = Attribute::create(['name' => 'Color', 'slug' => 'color', 'type' => 'text']);
    $red = $color->values()->create(['value' => 'Red']);
    $payload = ['name' => $product->name, 'type' => 'variable', 'price' => 20, 'stock' => 0, 'attribute_values' => [$red->id]];
    $row = ['sku' => 'SHIRT-RED', 'price' => 25, 'stock' => 4, 'attribute_value_ids' => [$red->id]];
    $route = route('admin.products.update', $product);

    $this->actingAs(adminUser())->put($route, $payload + [
        'variations' => [$row + ['image' => UploadedFile::fake()->image('red.png')]],
    ])->assertRedirect(route('admin.products.index'));

    $product->refresh();
    $route = route('admin.products.update', $product);
    $variation = $product->variations()->sole();
    $original = $variation->image_path;
    expect($original)->toStartWith('variations/');
    Storage::disk('public')->assertExists($original);

    $row['id'] = $variation->id;
    $this->put($route, $payload + [
        'variations' => [$row + ['image' => UploadedFile::fake()->image('new-red.png')]],
    ])->assertRedirect(route('admin.products.index'));

    $replacement = $variation->refresh()->image_path;
    Storage::disk('public')->assertExists($replacement);
    Storage::disk('public')->assertMissing($original);
    $this->get(route('admin.products.edit', $product))->assertOk()->assertSee(basename($replacement))->assertSee('SHIRT-RED');

    $this->put($route, $payload + [
        'variations' => [$row + ['remove_image' => 1]],
    ])->assertRedirect(route('admin.products.index'));

    $this->assertDatabaseHas('product_variations', ['id' => $variation->id, 'image_path' => null, 'sku' => 'SHIRT-RED']);
    Storage::disk('public')->assertMissing($replacement);
});

test('switching to a simple product removes variation images and saves simple stock', function () {
    Storage::fake('public')->put('variations/red.jpg', 'image');
    $product = Product::factory()->create(['type' => 'variable', 'stock' => 5]);
    $variation = $product->variations()->create(['price' => 20, 'stock' => 5, 'image_path' => 'variations/red.jpg']);

    $this->actingAs(adminUser())->put(route('admin.products.update', $product), [
        'name' => $product->name, 'type' => 'simple', 'price' => 30, 'stock' => 2,
        'variations' => [['id' => $variation->id]],
    ])->assertRedirect(route('admin.products.index'));

    $this->assertModelMissing($variation);
    $this->assertDatabaseHas('products', ['id' => $product->id, 'type' => 'simple', 'price' => 30, 'stock' => 2]);
    Storage::disk('public')->assertMissing('variations/red.jpg');
});

test('removing an option in the attribute manager preserves variations using the remaining options', function () {
    $product = Product::factory()->create(['type' => 'variable', 'price' => 15, 'stock' => 8]);
    $color = Attribute::create(['name' => 'Color', 'slug' => 'color', 'type' => 'text']);
    $red = $color->values()->create(['value' => 'Red']);
    $blue = $color->values()->create(['value' => 'Blue']);
    $product->attributeValues()->attach([$red->id, $blue->id]);
    $redVariation = $product->variations()->create(['price' => 15, 'stock' => 3]);
    $redVariation->attributeValues()->attach($red);
    $blueVariation = $product->variations()->create(['price' => 20, 'stock' => 5]);
    $blueVariation->attributeValues()->attach($blue);

    $this->actingAs(adminUser())->put(route('admin.attributes.update', $color), [
        'name' => 'Color', 'type' => 'text', 'options' => [['id' => $blue->id, 'value' => 'Blue']],
    ])->assertRedirect(route('admin.attributes.index'));

    $this->assertModelMissing($red);
    $this->assertModelMissing($redVariation);
    $this->assertModelExists($blueVariation);
    $this->assertDatabaseHas('products', ['id' => $product->id, 'price' => 20, 'stock' => 5]);

    $this->put(route('admin.attributes.update', $color), ['name' => 'Color', 'type' => 'text'])
        ->assertRedirect(route('admin.attributes.index'));

    $this->assertModelExists($color);
    $this->assertModelMissing($blue);
    $this->assertModelMissing($blueVariation);
    $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 0]);
});

test('a variation cannot use an unchecked option', function () {
    $product = Product::factory()->create(['type' => 'variable']);
    $color = Attribute::create(['name' => 'Color', 'slug' => 'color', 'type' => 'text']);
    $red = $color->values()->create(['value' => 'Red']);
    $blue = $color->values()->create(['value' => 'Blue']);

    $this->actingAs(adminUser())->from(route('admin.products.edit', $product))
        ->put(route('admin.products.update', $product), [
            'name' => $product->name, 'type' => 'variable', 'price' => 20, 'stock' => 5, 'attribute_values' => [$blue->id],
            'variations' => [['price' => 20, 'stock' => 5, 'attribute_value_ids' => [$red->id]]],
        ])
        ->assertRedirect(route('admin.products.edit', $product))
        ->assertSessionHasErrors(['variations.0.attribute_value_ids' => 'Choose one assigned option for each product attribute.']);

    $this->assertDatabaseMissing('product_variations', ['product_id' => $product->id]);
});

test('admin can update the marquee text', function () {
    $this->actingAs(adminUser())
        ->put(route('admin.settings.update'), ['marquee_text' => 'Big festival sale!'])
        ->assertRedirect();

    expect(Setting::get('marquee_text'))->toBe('Big festival sale!');
});

test('admin can view the orders list', function () {
    $this->actingAs(adminUser())
        ->get(route('admin.orders.index'))
        ->assertOk()
        ->assertSee('Orders');
});

test('admin sees an edit shortcut on the product preview page', function () {
    $product = Product::factory()->create();

    $this->actingAs(adminUser())
        ->get(route('products.show', $product))
        ->assertOk()
        ->assertSee('Edit product')
        ->assertSee(route('admin.products.edit', $product));
});

test('admin can view an order detail', function () {
    $order = Order::create([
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

    $this->actingAs(adminUser())
        ->get(route('admin.orders.show', $order))
        ->assertOk()
        ->assertSee('Order #'.$order->id)
        ->assertSee('Fulfillment');
});

test('admin can update an order status and tracking', function () {
    $order = Order::create([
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

    $this->actingAs(adminUser())
        ->patch(route('admin.orders.update', $order), [
            'status' => 'shipped',
            'carrier' => 'DHL',
            'tracking_number' => 'TRK123',
        ])
        ->assertRedirect();

    $order->refresh();

    expect($order->status)->toBe('shipped')
        ->and($order->carrier)->toBe('DHL')
        ->and($order->tracking_number)->toBe('TRK123')
        ->and($order->shipped_at)->not->toBeNull();
});

test('admin can assign a category when editing a product and remove the category without removing its products', function () {
    $product = Product::factory()->create(['name' => 'Desk Lamp', 'slug' => 'desk-lamp']);

    $this->actingAs(adminUser())->post(route('admin.categories.store'), ['name' => 'Desk Setup'])
        ->assertRedirect(route('admin.categories.index'));
    $category = Category::query()->where('slug', 'desk-setup')->sole();

    $this->put(route('admin.products.update', $product), [
        'name' => $product->name, 'type' => 'simple', 'price' => 25, 'stock' => 2, 'category_id' => $category->id,
    ])->assertRedirect(route('admin.products.index'));

    $this->assertDatabaseHas('products', ['id' => $product->id, 'category_id' => $category->id]);

    $this->delete(route('admin.categories.destroy', $category))->assertRedirect(route('admin.categories.index'));

    $this->assertDatabaseHas('products', ['id' => $product->id, 'category_id' => null]);
    $this->assertModelMissing($category);
});

test('a customer cannot create categories', function () {
    $this->actingAs(User::factory()->create())->post(route('admin.categories.store'), ['name' => 'Private'])
        ->assertForbidden();

    $this->assertDatabaseMissing('categories', ['slug' => 'private']);
});

test('admin can hide and restore a review from the dashboard and the public rating follows its visibility', function () {
    $product = Product::factory()->create(['name' => 'Reviewable lamp', 'type' => 'simple']);
    $review = ProductReview::factory()->for($product)->create(['rating' => 5, 'comment' => 'Useful and well made.']);
    ProductReview::factory()->for($product)->create(['rating' => 3, 'comment' => 'Works well.']);
    $list = route('admin.reviews.index');
    $publicPage = route('products.show', $product);

    $this->actingAs(adminUser())->get($list)
        ->assertOk()->assertSee('Reviewable lamp')->assertSee('Useful and well made.');
    $this->from($list)->patch(route('admin.reviews.update', $review), ['is_visible' => 0])
        ->assertRedirect($list);
    $this->get(route('admin.reviews.index', ['status' => 'hidden', 'q' => 'lamp']))
        ->assertOk()->assertSee('Useful and well made.')->assertDontSee('Works well.');

    $response = $this->get($publicPage)->assertOk()->assertDontSee('Useful and well made.')->assertSee('3.0 / 5');
    preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $response->getContent(), $matches);
    $schema = json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
    expect($schema['aggregateRating'])->toMatchArray(['ratingValue' => 3, 'reviewCount' => 1]);

    $this->from($list)->patch(route('admin.reviews.update', $review), ['is_visible' => 1])->assertRedirect($list);
    $this->get($publicPage)->assertSee('Useful and well made.')->assertSee('4.0 / 5');
});

test('customers cannot access review moderation for their own review', function () {
    $customer = User::factory()->create();
    $review = ProductReview::factory()->for($customer)->create();

    $this->actingAs($customer)->get(route('admin.reviews.index'))->assertForbidden();
    $this->patch(route('admin.reviews.update', $review), ['is_visible' => 0])->assertForbidden();

    $this->assertDatabaseHas('product_reviews', ['id' => $review->id, 'is_visible' => true]);
});

test('product pagination keeps search category featured and sort selections', function () {
    $category = Category::factory()->create();
    $products = collect(range(1, 16))->map(fn (int $price): Product => Product::factory()->create([
        'name' => "Desk Accessory {$price}",
        'category_id' => $category->id,
        'price' => $price,
        'is_featured' => false,
    ]));
    Product::factory()->for($category)->create(['name' => 'Desk Featured', 'is_featured' => true]);
    Product::factory()->create(['name' => 'Desk Uncategorized', 'is_featured' => false]);

    $filters = ['category' => $category->id, 'featured' => '0', 'q' => 'desk', 'sort' => 'price-asc'];
    $response = $this->actingAs(adminUser())->get(route('admin.products.index', $filters))->assertOk();

    expect($response->viewData('products')->pluck('id')->all())->toBe($products->take(15)->pluck('id')->all());
    $response->assertSee(route('admin.products.index', $filters + ['page' => 2]));

    $secondPage = $this->get(route('admin.products.index', $filters + ['page' => 2]))->assertOk();
    expect($secondPage->viewData('products')->pluck('id')->all())->toBe([$products->last()->id]);

    $uncategorized = $this->get(route('admin.products.index', ['q' => 'desk', 'category' => 0]))->assertOk();
    expect($uncategorized->viewData('products')->pluck('name')->all())->toBe(['Desk Uncategorized']);
});

test('attributes paginate and search option values within an attribute type', function () {
    foreach (range(1, 16) as $number) {
        $attribute = Attribute::query()->create([
            'name' => sprintf('Size %02d', $number),
            'slug' => "size-{$number}",
            'type' => 'text',
        ]);
        $attribute->values()->create(['value' => 'Small']);
    }
    Attribute::query()->create(['name' => 'Small Color', 'slug' => 'small-color', 'type' => 'color']);
    $filters = ['q' => 'small', 'type' => 'text', 'sort' => 'name-desc'];

    $response = $this->actingAs(adminUser())
        ->get(route('admin.attributes.index', $filters + ['page' => 2]))
        ->assertOk()
        ->assertSee('Size 01')
        ->assertDontSee('Size 02')
        ->assertDontSee('Small Color');

    expect($response->viewData('attributes')->total())->toBe(16);
});

test('categories sort matching names and slugs by product count', function () {
    $small = Category::factory()->create(['name' => 'A Fixtures', 'slug' => 'shop-fixtures']);
    $large = Category::factory()->create(['name' => 'Z Shop', 'slug' => 'z-shop']);
    Category::factory()->create(['name' => 'Other', 'slug' => 'other']);
    Product::factory()->count(2)->for($large)->create();

    $response = $this->actingAs(adminUser())
        ->get(route('admin.categories.index', ['q' => 'shop', 'sort' => 'products']))->assertOk();

    expect($response->viewData('categories')->pluck('id')->all())->toBe([$large->id, $small->id]);
});

test('page search and publication filters apply before title sorting', function () {
    $first = ContentPage::factory()->create(['title' => 'A Help', 'is_published' => true]);
    $last = ContentPage::factory()->create(['title' => 'Z Help', 'is_published' => true]);
    ContentPage::factory()->create(['title' => 'Draft Help', 'is_published' => false]);

    $response = $this->actingAs(adminUser())
        ->get(route('admin.pages.index', ['q' => 'help', 'status' => 'published', 'sort' => 'title']))->assertOk();

    expect($response->viewData('pages')->pluck('id')->all())->toBe([$first->id, $last->id]);
});

test('coupon status separates expired coupons from active and disabled coupons', function () {
    Coupon::factory()->create(['code' => 'WIN-ACTIVE', 'expires_at' => now()->addDay()]);
    Coupon::factory()->create(['code' => 'WIN-EXPIRED', 'expires_at' => now()->subDay()]);
    Coupon::factory()->create(['code' => 'WIN-DISABLED', 'expires_at' => now()->subDay(), 'is_active' => false]);

    $this->actingAs(adminUser())
        ->get(route('admin.coupons.index', ['q' => 'win', 'status' => 'expired', 'type' => 'fixed']))
        ->assertOk()
        ->assertSee('WIN-EXPIRED')
        ->assertDontSee('WIN-ACTIVE')
        ->assertDontSee('WIN-DISABLED');
});

test('review search groups customer and comment matches inside rating and visibility filters', function () {
    $customer = User::factory()->create(['name' => 'River Lane']);
    $byCustomer = ProductReview::factory()->for($customer)->create(['rating' => 5, 'comment' => 'Well made']);
    $byComment = ProductReview::factory()->create(['rating' => 5, 'comment' => 'Used by the river']);
    ProductReview::factory()->for($customer)->create(['rating' => 2, 'comment' => 'Poor fit']);
    $hidden = ProductReview::factory()->for($customer)->create(['rating' => 5, 'comment' => 'Hidden match']);
    $hidden->forceFill(['is_visible' => false])->save();

    $response = $this->actingAs(adminUser())
        ->get(route('admin.reviews.index', ['q' => 'river', 'status' => 'visible', 'rating' => '5']))
        ->assertOk();

    expect($response->viewData('reviews')->pluck('id')->sort()->values()->all())
        ->toBe([$byCustomer->id, $byComment->id]);
});

test('order search accepts a displayed order number and combines it with payment status', function () {
    $order = Order::query()->create([
        'name' => 'Customer Example',
        'email' => 'customer@example.test',
        'phone' => '5550101',
        'address' => '1 Example Street',
        'payment_method' => 'paypal',
        'payment_status' => 'paid',
        'subtotal' => 60,
        'total' => 60,
    ]);

    $this->actingAs(adminUser())
        ->get(route('admin.orders.index', ['q' => '#'.$order->id, 'payment' => 'paid']))
        ->assertOk()
        ->assertSee('Customer Example');

    $this->get(route('admin.orders.index', ['q' => '#'.$order->id, 'payment' => 'pending']))
        ->assertOk()
        ->assertDontSee('Customer Example');
});

test('dashboard pagination and order item pagination keep the complete order totals', function () {
    $orders = collect(range(1, 11))->map(fn (int $number): Order => Order::query()->create([
        'name' => "Example Customer {$number}",
        'email' => "customer{$number}@example.test",
        'phone' => '5550101',
        'address' => '1 Example Street',
        'payment_method' => 'cod',
        'subtotal' => 160,
        'total' => 160,
    ]));
    $order = $orders->first();
    $order->items()->createMany(collect(range(1, 16))->map(fn (int $number): array => [
        'product_name' => sprintf('Item %02d', $number),
        'price' => 10,
        'quantity' => 1,
        'subtotal' => 10,
    ])->all());

    $dashboard = $this->actingAs(adminUser())
        ->get(route('admin.dashboard', ['page' => 2]))
        ->assertOk();
    expect($dashboard->viewData('recentOrders')->pluck('id')->all())->toBe([$order->id]);

    $this->get(route('admin.orders.show', ['order' => $order, 'page' => 2]))
        ->assertOk()
        ->assertSee('Item 16')
        ->assertDontSee('Item 15')
        ->assertSee('$160.00');
});
