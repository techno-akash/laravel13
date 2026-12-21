<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\TestEmail;
use App\Models\Setting;
use App\Services\MailSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

class SettingController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings.edit', [
            'settings' => Setting::query()->whereIn('key', [
                'marquee_text', 'banner_title', 'banner_description', 'seo_home_title',
                'seo_home_description', 'seo_share_image', 'seo_noindex',
                'shipping_flat_rate', 'free_shipping_threshold', 'tax_rate',
                MailSettings::CUSTOMER_ENABLED, MailSettings::ADMIN_ENABLED, MailSettings::STORE_EMAIL,
                MailSettings::FROM_NAME, MailSettings::ADMIN_RECIPIENTS,
            ])->pluck('value', 'key'),
            'defaultFromAddress' => MailSettings::fromAddress(),
            'defaultFromName' => MailSettings::fromName(),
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
            'shipping_flat_rate' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'free_shipping_threshold' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            MailSettings::STORE_EMAIL => ['nullable', 'email', 'max:254'],
            MailSettings::FROM_NAME => ['nullable', 'string', 'max:100'],
            MailSettings::ADMIN_RECIPIENTS => ['nullable', 'string', 'max:500'],
            MailSettings::CUSTOMER_ENABLED => ['sometimes', 'boolean'],
            MailSettings::ADMIN_ENABLED => ['sometimes', 'boolean'],
        ]);

        if (MailSettings::hasInvalidRecipients($validated[MailSettings::ADMIN_RECIPIENTS] ?? null)) {
            throw ValidationException::withMessages([
                MailSettings::ADMIN_RECIPIENTS => 'Enter valid email addresses separated by commas.',
            ]);
        }

        if (array_key_exists(MailSettings::ADMIN_RECIPIENTS, $validated)) {
            $validated[MailSettings::ADMIN_RECIPIENTS] = MailSettings::formatRecipients($validated[MailSettings::ADMIN_RECIPIENTS]);
        }

        DB::transaction(function () use ($validated): void {
            foreach ($validated as $key => $value) {
                Setting::put($key, (string) ($value ?? ''));
            }
        });

        return back()->with('success', 'Settings saved.');
    }

    public function testEmail(Request $request): RedirectResponse
    {
        $user = $request->user();
        $recipient = MailSettings::storeEmail() ?? (string) $user->email;

        try {
            Mail::to($recipient)->send(new TestEmail($user->name));
        } catch (Throwable $exception) {
            Log::error('Unable to send the test email.', [
                'user_id' => $user->id,
                'recipient' => $recipient,
                'exception' => $exception,
            ]);

            return back()->with('error', 'Test email could not be sent. Check your mail configuration and logs.');
        }

        return back()->with('success', 'Test email sent to '.$recipient.'.');
    }
}
