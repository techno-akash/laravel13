<?php

namespace App\Providers;

use App\Models\ContentPage;
use App\Models\Setting;
use App\Services\CartService;
use App\Services\MarketingService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('registration', function (Request $request) {
            return [
                Limit::perMinute(5)->by($request->ip()),
                Limit::perHour(10)->by($request->ip()),
            ];
        });

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by($request->input('email').'|'.$request->ip());
        });

        RateLimiter::for('reviews', function (Request $request) {
            return Limit::perMinute(10)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('coupons', function (Request $request) {
            return Limit::perMinute(10)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('checkout', function (Request $request) {
            return Limit::perMinute(10)->by($request->user()?->id ?: $request->ip());
        });

        View::composer('layouts.app', function ($view) {
            $settings = Setting::query()->whereIn('key', [
                'marquee_text', 'seo_home_title', 'seo_home_description', 'seo_share_image', 'seo_noindex',
                ...MarketingService::SETTINGS,
            ])->pluck('value', 'key');
            $seo = $view->getData()['seo'] ?? [];
            $seo['noindex'] = $settings->get('seo_noindex') === '1' || ($seo['noindex'] ?? empty($seo['canonical']));

            if ($seo['use_home_settings'] ?? false) {
                $seo['title'] = $settings->get('seo_home_title') ?: null;
                $seo['description'] = $settings->get('seo_home_description') ?: 'Discover featured products and browse the catalog at '.config('app.store_name').'.';
            }

            $seo['image'] ??= $settings->get('seo_share_image');
            $marketingEvent = $view->getData()['marketingEvent'] ?? null;
            $tagManager = $settings->get('google_tag_manager_id');
            $marketing = [
                'tagManager' => $tagManager,
                'analytics' => $tagManager ? null : $settings->get('google_analytics_id'),
                'metaPixel' => $tagManager ? null : $settings->get('meta_pixel_id'),
                'trackPage' => (request()->routeIs('home', 'products.show', 'pages.show') && ! request()->filled('q'))
                    || ($marketingEvent['name'] ?? null) === 'purchase',
                'event' => $marketingEvent,
            ];

            $view->with([
                'cartCount' => app(CartService::class)->count(),
                'siteMarquee' => $settings->get('marquee_text'),
                'seo' => $seo,
                'googleVerification' => $settings->get('google_site_verification'),
                'bingVerification' => $settings->get('bing_site_verification'),
                'marketing' => $marketing,
                'marketingConfigured' => ! request()->user()?->is_admin
                    && ($marketing['tagManager'] || $marketing['analytics'] || $marketing['metaPixel']),
                'footerPages' => ContentPage::query()->where('is_published', true)->where('show_in_footer', true)
                    ->orderBy('title')->get(['title', 'slug']),
            ]);
        });
    }
}
