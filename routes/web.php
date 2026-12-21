<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ContentPageController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductReviewController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/search/suggestions', [HomeController::class, 'suggestions'])->name('products.search.suggestions');
Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');
Route::get('/pages/{page:slug}', ContentPageController::class)->name('pages.show');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('seo.sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('seo.robots');

Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'create'])->name('register');
    Route::post('/register', [AuthController::class, 'store'])
        ->middleware('throttle:registration')
        ->name('register.store');

    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login.store');

    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])
        ->middleware('throttle:30,1')
        ->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])
        ->middleware('throttle:30,1')
        ->name('auth.google.callback');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/add/{product}', [CartController::class, 'add'])->name('cart.add');
Route::patch('/cart/update/{product}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/remove/{product}', [CartController::class, 'remove'])->name('cart.remove');
Route::post('/cart/coupon', [CartController::class, 'applyCoupon'])
    ->middleware('throttle:coupons')
    ->name('cart.coupon');
Route::delete('/cart/coupon', [CartController::class, 'removeCoupon'])->name('cart.coupon.remove');

Route::middleware('auth')->group(function () {
    Route::post('/products/{product}/reviews', [ProductReviewController::class, 'store'])
        ->middleware('throttle:reviews')
        ->name('products.reviews.store');
    Route::delete('/products/{product}/reviews/{review}', [ProductReviewController::class, 'destroy'])->name('products.reviews.destroy');

    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [CheckoutController::class, 'store'])
        ->middleware('throttle:checkout')
        ->name('checkout.store');
    Route::get('/checkout/success/{order}', [CheckoutController::class, 'success'])->name('checkout.success');

    Route::get('/payment/paypal/return', [PaymentController::class, 'paypalReturn'])->name('payment.paypal.return');
    Route::get('/payment/paypal/cancel/{order}', [PaymentController::class, 'paypalCancel'])->name('payment.paypal.cancel');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])
        ->middleware('throttle:30,1')
        ->name('orders.cancel');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

    Route::get('orders', [Admin\OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/export', [Admin\OrderController::class, 'export'])->name('orders.export');
    Route::get('orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
    Route::patch('orders/{order}', [Admin\OrderController::class, 'update'])->name('orders.update');
    Route::post('orders/{order}/refund', [Admin\OrderController::class, 'refund'])->name('orders.refund');

    Route::get('reviews', [Admin\ProductReviewController::class, 'index'])->name('reviews.index');
    Route::patch('reviews/{review}', [Admin\ProductReviewController::class, 'update'])->name('reviews.update');

    Route::resource('products', Admin\ProductController::class)->except('show');
    Route::delete('products/{product}/images/{image}', [Admin\ProductController::class, 'destroyImage'])
        ->name('products.images.destroy');
    Route::post('products/{product}/images/reorder', [Admin\ProductController::class, 'reorderImages'])
        ->name('products.images.reorder');

    Route::resource('coupons', Admin\CouponController::class)->except('show');
    Route::resource('categories', Admin\CategoryController::class)->except('show');
    Route::resource('pages', Admin\ContentPageController::class)->except(['show', 'destroy']);

    Route::resource('attributes', Admin\AttributeController::class)->except('show');

    Route::get('settings', [Admin\SettingController::class, 'edit'])->name('settings.edit');
    Route::get('settings/logs', Admin\LogController::class)->name('settings.logs');
    Route::put('settings', [Admin\SettingController::class, 'update'])->name('settings.update');
    Route::post('settings/test-email', [Admin\SettingController::class, 'testEmail'])
        ->middleware('throttle:5,1')
        ->name('settings.test-email');
    Route::get('marketing', [Admin\MarketingController::class, 'edit'])->name('marketing.edit');
    Route::put('marketing', [Admin\MarketingController::class, 'update'])->name('marketing.update');
});
