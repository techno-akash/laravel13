<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\MarketingService;
use App\Services\SeoService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MarketingController extends Controller
{
    public function edit(SeoService $seo): View
    {
        $settings = Setting::query()->whereIn('key', MarketingService::SETTINGS)->pluck('value', 'key');

        return view('admin.marketing.edit', [
            'settings' => $settings,
            'sitemapUrl' => $seo->route('seo.sitemap'),
            'indexingPaused' => Setting::get('seo_noindex', '0') === '1',
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'google_site_verification' => ['nullable', 'string', 'max:255', 'regex:/\A[A-Za-z0-9_-]+\z/'],
            'bing_site_verification' => ['nullable', 'string', 'max:255', 'regex:/\A[A-Za-z0-9_-]+\z/'],
            'google_tag_manager_id' => ['nullable', 'string', 'max:30', 'regex:/\AGTM-[A-Z0-9]+\z/', 'prohibits:google_analytics_id,meta_pixel_id'],
            'google_analytics_id' => ['nullable', 'string', 'max:30', 'regex:/\AG-[A-Z0-9]+\z/'],
            'meta_pixel_id' => ['nullable', 'string', 'regex:/\A[0-9]{5,25}\z/'],
        ], [
            'google_tag_manager_id.prohibits' => 'Choose Tag Manager or the direct Analytics and Pixel integrations.',
        ]);

        DB::transaction(function () use ($validated): void {
            foreach (MarketingService::SETTINGS as $key) {
                Setting::put($key, $validated[$key] ?? null);
            }
        });

        return redirect()->route('admin.marketing.edit')->with('success', 'Marketing settings saved.');
    }
}
