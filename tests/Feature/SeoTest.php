<?php

use App\Models\Category;
use App\Models\ContentPage;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

test('published pages are public and listed in the footer while drafts stay private', function () {
    $page = ContentPage::factory()->create([
        'title' => 'Shipping information',
        'slug' => 'shipping',
        'body' => '<script>example</script>',
        'is_published' => true,
        'show_in_footer' => true,
    ]);
    $draft = ContentPage::factory()->create(['show_in_footer' => true]);

    $this->get(route('pages.show', ['page' => $page->slug]))
        ->assertOk()
        ->assertSee('&lt;script&gt;example&lt;/script&gt;', false)
        ->assertDontSee('<script>example</script>', false);
    $this->get(route('pages.show', ['page' => $draft->slug]))->assertNotFound();
    $this->get(route('home'))->assertSee('Shipping information')->assertDontSee($draft->title);
});

test('admin can publish an edited draft without changing the page address', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['is_admin' => true])->save();

    $this->actingAs($admin)->post(route('admin.pages.store'), [
        'title' => 'About Northline', 'body' => 'Our store.', 'is_published' => 0, 'show_in_footer' => 0,
    ])->assertRedirect(route('admin.pages.index'));
    $page = ContentPage::query()->where('slug', 'about-northline')->sole();

    $this->put(route('admin.pages.update', $page), [
        'title' => 'About our store', 'slug' => 'new-address', 'body' => 'Our store.',
        'is_published' => 1, 'show_in_footer' => 1,
    ])->assertRedirect(route('admin.pages.index'));
    $this->assertDatabaseHas('content_pages', ['id' => $page->id, 'slug' => 'about-northline', 'is_published' => true]);
});

test('customer cannot publish a cms page', function () {
    $this->actingAs(User::factory()->create())->post(route('admin.pages.store'), [
        'title' => 'Unauthorized', 'body' => 'Private', 'is_published' => 1, 'show_in_footer' => 1,
    ])->assertForbidden();

    $this->assertDatabaseMissing('content_pages', ['slug' => 'unauthorized']);
});

test('product seo uses the configured public domain and publishes structured pricing data', function () {
    config(['app.url' => 'https://shop.example.com']);
    $product = Product::factory()->create([
        'name' => 'Desk Lamp', 'slug' => 'desk-lamp', 'type' => 'simple', 'price' => 29, 'stock' => 2,
        'seo_title' => 'Adjustable desk lamp', 'seo_description' => 'A focused light for your workspace.',
    ]);

    $response = $this->get(route('products.show', ['product' => $product->slug, 'utm_source' => 'campaign'], false));
    $response->assertOk()
        ->assertSee('<title>Adjustable desk lamp · Northline</title>', false)
        ->assertSee('<link rel="canonical" href="https://shop.example.com/products/desk-lamp">', false)
        ->assertSee('A focused light for your workspace.')
        ->assertDontSee('name="robots" content="noindex', false);

    preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $response->getContent(), $matches);
    $schema = json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
    expect($schema['offers'])->toMatchArray(['price' => '29.00', 'priceCurrency' => 'USD']);
});

test('sitemap includes canonical public urls and excludes draft and empty category pages', function () {
    config(['app.url' => 'https://shop.example.com']);
    $category = Category::factory()->create(['slug' => 'audio']);
    Category::factory()->create(['slug' => 'empty']);
    Product::factory()->for($category)->create(['slug' => 'headphones']);
    ContentPage::factory()->create(['slug' => 'about', 'is_published' => true]);
    ContentPage::factory()->create(['slug' => 'draft']);

    $response = $this->get('/sitemap.xml')->assertOk();
    $content = $response->streamedContent();
    $xml = simplexml_load_string($content);
    expect(array_map('strval', iterator_to_array($xml->url, false)))->toHaveCount(4);
    expect(array_map(fn ($url): string => (string) $url->loc, iterator_to_array($xml->url, false)))
        ->toBe(['https://shop.example.com/', 'https://shop.example.com/?category=audio', 'https://shop.example.com/products/headphones', 'https://shop.example.com/pages/about']);
    expect($content)->toContain('<lastmod>');
    $this->get('/robots.txt')
        ->assertSee('Disallow: /admin')
        ->assertSee('Disallow: /checkout')
        ->assertSee('Disallow: /orders')
        ->assertSee('Sitemap: https://shop.example.com/sitemap.xml');
});

test('search and cart stay out of indexing and site settings can pause indexing across the storefront', function () {
    $this->get('/?q=desk')->assertSee('name="robots" content="noindex, follow"', false);
    $this->get('/cart')->assertSee('name="robots" content="noindex, follow"', false);
    $this->get('/search/suggestions?q=desk')->assertHeader('X-Robots-Tag', 'noindex');

    Setting::put('seo_noindex', '1');
    $this->get('/')->assertSee('name="robots" content="noindex, follow"', false);
    $this->get('/sitemap.xml')->assertNotFound();
    $this->get('/robots.txt')->assertDontSee('Sitemap:');
});

test('site settings update the homepage banner, search snippet and social image', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['is_admin' => true])->save();
    Product::factory()->create(['is_featured' => true]);

    $this->actingAs($admin)->put(route('admin.settings.update'), [
        'banner_title' => 'Work better at your desk',
        'banner_description' => 'Find everyday workspace essentials.',
        'seo_home_title' => 'Desk and audio essentials',
        'seo_home_description' => 'Browse desk and audio essentials at Northline.',
        'seo_share_image' => 'https://shop.example.com/social.jpg',
    ])->assertRedirect();

    $this->get('/')
        ->assertOk()
        ->assertSee('Work better at your desk')
        ->assertSee('Find everyday workspace essentials.')
        ->assertSee('<title>Desk and audio essentials · Northline</title>', false)
        ->assertSee('<meta name="description" content="Browse desk and audio essentials at Northline.">', false)
        ->assertSee('<meta property="og:image" content="https://shop.example.com/social.jpg">', false)
        ->assertSee('<meta name="twitter:card" content="summary_large_image">', false)
        ->assertSee('<meta name="twitter:title" content="Desk and audio essentials · Northline">', false);
});

test('catalog pages render a single h1 heading when there is no featured product', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('<h1 id="catalog-heading">All products</h1>', false);

    $category = Category::factory()->create(['name' => 'Audio', 'slug' => 'audio']);
    Product::factory()->for($category)->create();

    $this->get(route('home', ['category' => 'audio']))
        ->assertOk()
        ->assertSee('<h1 id="catalog-heading">Audio</h1>', false)
        ->assertDontSee('<h2 id="catalog-heading">', false);
});

test('social metadata uses page-specific open graph types', function () {
    config(['app.url' => 'https://shop.example.com']);

    $this->get('/')
        ->assertSee('<meta property="og:type" content="website">', false)
        ->assertSee('<meta name="twitter:card" content="summary">', false);

    $product = Product::factory()->create(['slug' => 'desk-lamp']);
    $this->get(route('products.show', $product->slug))
        ->assertSee('<meta property="og:type" content="product">', false);

    $page = ContentPage::factory()->create(['slug' => 'about', 'is_published' => true]);
    $this->get(route('pages.show', $page->slug))
        ->assertSee('<meta property="og:type" content="article">', false);
});

test('sitemap sections expose chunked public urls', function () {
    config(['app.url' => 'https://shop.example.com']);
    $category = Category::factory()->create(['slug' => 'audio']);
    Product::factory()->for($category)->create(['slug' => 'headphones']);
    ContentPage::factory()->create(['slug' => 'about', 'is_published' => true]);

    expect($this->get('/sitemap/products-1.xml')->assertOk()->streamedContent())
        ->toContain('https://shop.example.com/products/headphones');

    expect($this->get('/sitemap/categories-1.xml')->assertOk()->streamedContent())
        ->toContain('https://shop.example.com/?category=audio');

    expect($this->get('/sitemap/pages-1.xml')->assertOk()->streamedContent())
        ->toContain('https://shop.example.com/')
        ->toContain('https://shop.example.com/pages/about');

    $this->get('/sitemap/invalid-1.xml')->assertNotFound();
});

test('storefront caches refresh when catalog and footer content changes', function () {
    $category = Category::factory()->create(['name' => 'Old Category', 'slug' => 'old-category']);
    $product = Product::factory()->for($category)->create(['name' => 'Old Featured', 'is_featured' => true, 'stock' => 5]);
    $page = ContentPage::factory()->create([
        'title' => 'Old Footer Page',
        'slug' => 'old-footer',
        'is_published' => true,
        'show_in_footer' => true,
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee('Old Featured')
        ->assertSee('Old Category')
        ->assertSee('Old Footer Page');

    $product->update(['name' => 'New Featured']);
    $category->update(['name' => 'New Category']);
    $page->update(['title' => 'New Footer Page']);

    $this->get('/')
        ->assertOk()
        ->assertSee('New Featured')
        ->assertDontSee('Old Featured')
        ->assertSee('New Category')
        ->assertSee('New Footer Page')
        ->assertDontSee('Old Footer Page');
});

test('storefront caches persist plain arrays with the database cache driver', function () {
    config(['cache.default' => 'database']);

    $category = Category::factory()->create(['name' => 'Audio', 'slug' => 'audio']);
    Product::factory()->for($category)->create(['name' => 'Studio Headphones', 'is_featured' => true]);
    ContentPage::factory()->create([
        'title' => 'Shipping',
        'slug' => 'shipping',
        'is_published' => true,
        'show_in_footer' => true,
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee('Studio Headphones')
        ->assertSee('Audio')
        ->assertSee('Shipping');

    expect(Cache::store('database')->get('home.categories.v2'))->toBeArray()
        ->and(Cache::store('database')->get('home.featured.v2'))->toBeArray()
        ->and(Cache::store('database')->get('layout.footer_pages.v2'))->toBeArray();

    $this->get('/')
        ->assertOk()
        ->assertSee('Studio Headphones')
        ->assertSee('Audio')
        ->assertSee('Shipping');
});
