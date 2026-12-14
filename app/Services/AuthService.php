<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function __construct(private readonly AccountMailer $mailer) {}

    /**
     * Register a new user.
     *
     * @param  array{name: string, email: string, mobile: string, password: string}  $data
     */
    public function register(array $data): User
    {
        $user = DB::transaction(fn (): User => User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'mobile' => $data['mobile'],
            'password' => $data['password'],
        ]));

        $this->mailer->welcome($user);

        return $user;
    }

    /**
     * Attempt to authenticate a user with the given credentials.
     *
     * @param  array{email: string, password: string}  $credentials
     *
     * @throws ValidationException
     */
    public function login(array $credentials, bool $remember = false): User
    {
        if (! Auth::attempt($credentials, $remember)) {
            throw ValidationException::withMessages([
                'email' => 'These credentials do not match our records.',
            ]);
        }

        return Auth::user();
    }
}
