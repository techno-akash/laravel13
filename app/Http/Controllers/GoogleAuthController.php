<?php

namespace App\Http\Controllers;

use App\Services\GoogleAuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Throwable;

class GoogleAuthController extends Controller
{
    public function __construct(private readonly GoogleAuthService $google) {}

    public function redirect(): RedirectResponse
    {
        if (! $this->google->configured()) {
            return redirect()->route('login')->with('error', 'Google login is not configured yet.');
        }

        return $this->google->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        try {
            $user = $this->google->userFromCallback();
        } catch (ValidationException $exception) {
            $message = collect($exception->errors())->flatten()->first()
                ?: 'Google login could not be completed.';

            return redirect()->route('login')->with('error', $message);
        } catch (Throwable $exception) {
            Log::warning('Google login failed.', ['exception' => $exception]);

            return redirect()->route('login')
                ->with('error', 'Google login could not be completed. Please try again.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        $fallback = $user->is_admin ? route('admin.dashboard') : route('home');

        return redirect()->intended($fallback)
            ->with('success', $user->wasRecentlyCreated ? 'Account created successfully.' : 'Welcome back!');
    }
}
