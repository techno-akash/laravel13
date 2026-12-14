<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SettingController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings.edit', [
            'settings' => Setting::query()->whereIn('key', [
                'marquee_text', 'banner_title', 'banner_description', 'seo_home_title',
                'seo_home_description', 'seo_share_image', 'seo_noindex',
            ])->pluck('value', 'key'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'marquee_text' => ['nullable', 'string', 'max:500'],
            'banner_title' => ['nullable', 'string', 'max:100'],
            'banner_description' => ['nullable', 'string', 'max:160'],
            'seo_home_title' => ['nullable', 'string', 'max:70'],
            'seo_home_description' => ['nullable', 'string', 'max:170'],
            'seo_share_image' => ['nullable', 'url:http,https', 'max:2048'],
            'seo_noindex' => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($validated): void {
            foreach ($validated as $key => $value) {
                Setting::put($key, (string) ($value ?? ''));
            }
        });

        return back()->with('success', 'Settings saved.');
    }
}
