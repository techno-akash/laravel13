<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ContentPageController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NewPasswordController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderReturnController;
use App\Http\Controllers\PasswordResetLinkController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductReviewController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SupportController;
use App\Http\Controllers\WishlistController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/search/suggestions', [HomeController::class, 'suggestions'])->middleware('throttle:60,1')->name('products.search.suggestions');
Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');
Route::get('/pages/{page:slug}', ContentPageController::class)->name('pages.show');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('seo.sitemap');
Route::get('/sitemap/{section}-{page}.xml', [SitemapController::class, 'section'])
    ->whereIn('section', ['pages', 'categories', 'products'])
    ->whereNumber('page')
    ->name('seo.sitemap.section');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('seo.robots');

Route::get('/support', [SupportController::class, 'index'])->name('support.index');
Route::get('/support/bootstrap', [SupportController::class, 'bootstrap'])->middleware('throttle:120,1')->name('support.bootstrap');
Route::get('/support/unread', [SupportController::class, 'unread'])->middleware('throttle:120,1')->name('support.unread');
Route::post('/support/conversations', [SupportController::class, 'store'])
    ->middleware('throttle:support')
    ->name('support.conversations.store');
Route::get('/support/conversations/{conversation}/messages', [SupportController::class, 'poll'])
    ->middleware('throttle:120,1')
    ->name('support.conversations.messages');
Route::post('/support/conversations/{conversation}/messages', [SupportController::class, 'sendMessage'])
    ->middleware('throttle:support')
    ->name('support.conversations.messages.store');
Route::post('/support/conversations/{conversation}/read', [SupportController::class, 'read'])
    ->middleware('throttle:120,1')
    ->name('support.conversations.read');

Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'create'])->name('register');
    Route::post('/register', [AuthController::class, 'store'])
        ->middleware('throttle:registration')
        ->name('register.store');

    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login.store');

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.store');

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
Route::post('/cart/coupon/best', [CartController::class, 'applyBestCoupon'])
    ->middleware('throttle:coupons')
    ->name('cart.coupon.best');
Route::delete('/cart/coupon', [CartController::class, 'removeCoupon'])->name('cart.coupon.remove');

Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
Route::post('/checkout', [CheckoutController::class, 'store'])
    ->middleware('throttle:checkout')
    ->name('checkout.store');
Route::get('/checkout/success/{order}', [CheckoutController::class, 'success'])->name('checkout.success');

Route::get('/payment/paypal/return', [PaymentController::class, 'paypalReturn'])->name('payment.paypal.return');
Route::get('/payment/paypal/cancel/{order}', [PaymentController::class, 'paypalCancel'])->name('payment.paypal.cancel');
Route::get('/payment/stripe/return', [PaymentController::class, 'stripeReturn'])->name('payment.stripe.return');
Route::get('/payment/stripe/cancel/{order}', [PaymentController::class, 'stripeCancel'])->name('payment.stripe.cancel');
Route::post('/payment/stripe/webhook', [PaymentController::class, 'stripeWebhook'])->name('payment.stripe.webhook');

Route::get('/orders/{order}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice');
Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])
    ->middleware('throttle:30,1')
    ->name('orders.cancel');
Route::post('/orders/{order}/return', [OrderReturnController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('orders.returns.store');

Route::middleware('auth')->group(function () {
    Route::get('/account', [AccountController::class, 'index'])->name('account.index');
    Route::put('/account', [AccountController::class, 'update'])->name('account.update');
    Route::put('/account/password', [AccountController::class, 'password'])->name('account.password');

    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/wishlist/{product}', [WishlistController::class, 'store'])->name('wishlist.store');
    Route::delete('/wishlist/{product}', [WishlistController::class, 'destroy'])->name('wishlist.destroy');

    Route::post('/products/{product}/reviews', [ProductReviewController::class, 'store'])
        ->middleware('throttle:reviews')
        ->name('products.reviews.store');
    Route::delete('/products/{product}/reviews/{review}', [ProductReviewController::class, 'destroy'])->name('products.reviews.destroy');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

    Route::get('orders', [Admin\OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/export', [Admin\OrderController::class, 'export'])->name('orders.export');
    Route::post('orders/bulk', [Admin\OrderController::class, 'bulk'])->name('orders.bulk');
    Route::get('orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
    Route::patch('orders/{order}', [Admin\OrderController::class, 'update'])->name('orders.update');
    Route::post('orders/{order}/refund', [Admin\OrderController::class, 'refund'])->name('orders.refund');

    Route::get('returns', [Admin\OrderReturnController::class, 'index'])->name('returns.index');
    Route::patch('returns/{orderReturn}', [Admin\OrderReturnController::class, 'update'])->name('returns.update');

    Route::get('customers', [Admin\CustomerController::class, 'index'])->name('customers.index');
    Route::get('customers/{customer}', [Admin\CustomerController::class, 'show'])->name('customers.show');

    Route::get('support', [Admin\SupportController::class, 'index'])->name('support.index');
    Route::get('support/list', [Admin\SupportController::class, 'list'])->name('support.list');
    Route::get('support/unread', [Admin\SupportController::class, 'unread'])->name('support.unread');
    Route::get('support/{conversation}', [Admin\SupportController::class, 'show'])->name('support.show');
    Route::get('support/{conversation}/messages', [Admin\SupportController::class, 'messages'])->name('support.messages');
    Route::post('support/{conversation}/messages', [Admin\SupportController::class, 'storeMessage'])
        ->middleware('throttle:support')
        ->name('support.messages.store');
    Route::patch('support/{conversation}/status', [Admin\SupportController::class, 'updateStatus'])
        ->middleware('throttle:support')
        ->name('support.status.update');

    Route::get('reports/sales', [Admin\ReportController::class, 'sales'])->name('reports.sales');
    Route::get('reports/sales/print', [Admin\ReportController::class, 'printSales'])->name('reports.sales.print');
    Route::get('reports/sales/export', [Admin\ReportController::class, 'exportSales'])->name('reports.sales.export');

    Route::get('reviews', [Admin\ProductReviewController::class, 'index'])->name('reviews.index');
    Route::patch('reviews/{review}', [Admin\ProductReviewController::class, 'update'])->name('reviews.update');

    Route::post('products/bulk', [Admin\ProductController::class, 'bulk'])->name('products.bulk');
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
