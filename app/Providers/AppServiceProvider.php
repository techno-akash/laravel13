<?php

namespace App\Providers;

use App\Models\ContentPage;
use App\Models\Setting;
use App\Services\CartService;
use App\Services\SupportService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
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

        RateLimiter::for('support', function (Request $request) {
            return Limit::perMinute(40)->by(($request->user()?->id ?: $request->ip()).'|support');
        });

        View::composer('layouts.app', function ($view) {
            $settings = Setting::allValues();
            $setting = fn (string $key): ?string => $settings[$key] ?? null;
            $seo = $view->getData()['seo'] ?? [];
            $seo['noindex'] = $setting('seo_noindex') === '1' || ($seo['noindex'] ?? empty($seo['canonical']));

            if ($seo['use_home_settings'] ?? false) {
                $seo['title'] = $setting('seo_home_title') ?: null;
                $seo['description'] = $setting('seo_home_description') ?: 'Discover featured products and browse the catalog at '.config('app.store_name').'.';
            }

            $seo['image'] ??= $setting('seo_share_image');
            $marketingEvent = $view->getData()['marketingEvent'] ?? null;
            $tagManager = $setting('google_tag_manager_id');
            $marketing = [
                'tagManager' => $tagManager,
                'analytics' => $tagManager ? null : $setting('google_analytics_id'),
                'metaPixel' => $tagManager ? null : $setting('meta_pixel_id'),
                'trackPage' => (request()->routeIs('home', 'products.show', 'pages.show') && ! request()->filled('q'))
                    || ($marketingEvent['name'] ?? null) === 'purchase',
                'event' => $marketingEvent,
            ];

            $view->with([
                'cartCount' => app(CartService::class)->count(),
                'siteMarquee' => $setting('marquee_text'),
                'seo' => $seo,
                'googleVerification' => $setting('google_site_verification'),
                'bingVerification' => $setting('bing_site_verification'),
                'marketing' => $marketing,
                'marketingConfigured' => ! request()->user()?->is_admin
                    && ($marketing['tagManager'] || $marketing['analytics'] || $marketing['metaPixel']),
                'footerPages' => ContentPage::hydrate(Cache::remember(
                    'layout.footer_pages.v2',
                    now()->addMinutes(10),
                    fn (): array => ContentPage::query()->where('is_published', true)->where('show_in_footer', true)
                        ->orderBy('title')->get(['title', 'slug'])
                        ->map(fn (ContentPage $page): array => $page->getAttributes())
                        ->all(),
                )),
                'supportState' => $view->getData()['supportState'] ?? app(SupportService::class)->bootstrap(request()),
            ]);
        });

        View::composer('layouts.admin', function ($view): void {
            $view->with('supportAdminUnread', app(SupportService::class)->adminUnreadCount());
        });
    }
}
