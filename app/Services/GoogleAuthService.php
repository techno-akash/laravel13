<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse;

class GoogleAuthService
{
    public function __construct(private readonly AccountMailer $mailer) {}

    public function configured(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'));
    }

    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    public function userFromCallback(): User
    {
        return $this->resolve(Socialite::driver('google')->user());
    }

    public function resolve(SocialiteUser $googleUser): User
    {
        $googleId = trim((string) $googleUser->getId());
        $email = Str::lower(trim((string) $googleUser->getEmail()));
        $verified = ($googleUser->getRaw()['email_verified'] ?? false) === true;

        if ($googleId === '' || $email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL) || ! $verified) {
            throw ValidationException::withMessages([
                'google' => 'Google did not return a verified email address.',
            ]);
        }

        $user = User::query()->where('google_id', $googleId)->first();

        if ($user) {
            return $user;
        }

        $user = User::query()->where('email', $email)->first();

        if ($user) {
            if (filled($user->google_id) && $user->google_id !== $googleId) {
                throw ValidationException::withMessages([
                    'google' => 'This email is already linked to another Google account.',
                ]);
            }

            $user->forceFill([
                'google_id' => $googleId,
                'avatar_url' => $user->avatar_url ?: $googleUser->getAvatar(),
            ])->save();

            return $user;
        }

        $user = User::create([
            'name' => $googleUser->getName() ?: Str::before($email, '@'),
            'email' => $email,
            'mobile' => null,
            'password' => Str::password(40),
            'google_id' => $googleId,
            'avatar_url' => $googleUser->getAvatar(),
        ]);

        $this->mailer->welcome($user);

        return $user;
    }
}
