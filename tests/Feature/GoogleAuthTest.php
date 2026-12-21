<?php

use App\Mail\WelcomeMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

uses(RefreshDatabase::class);

function configureGoogleLogin(): void
{
    config([
        'services.google.client_id' => 'google-client-id',
        'services.google.client_secret' => 'google-client-secret',
        'services.google.redirect' => 'http://localhost/auth/google/callback',
    ]);
}

function fakeGoogleUser(array $overrides = []): void
{
    Socialite::fake('google', SocialiteUser::fake(array_merge([
        'id' => 'google-user-1',
        'name' => 'Google User',
        'email' => 'google.user@yopmail.com',
        'avatar' => 'https://example.com/avatar.jpg',
        'email_verified' => true,
    ], $overrides)));
}

test('google button is hidden when google login is not configured', function () {
    config(['services.google.client_id' => null, 'services.google.client_secret' => null]);

    $this->get('/login')->assertOk()->assertDontSee('Continue with Google');
    $this->get('/register')->assertOk()->assertDontSee('Continue with Google');
});

test('google button is shown on login and register when configured', function () {
    configureGoogleLogin();

    $this->get('/login')->assertOk()->assertSee('Continue with Google');
    $this->get('/register')->assertOk()->assertSee('Continue with Google');
});

test('google redirect explains when login is not configured', function () {
    config(['services.google.client_id' => null, 'services.google.client_secret' => null]);

    $this->get(route('auth.google.redirect'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error');
});

test('google redirect sends users to google', function () {
    configureGoogleLogin();
    Socialite::fake('google');

    $this->get(route('auth.google.redirect'))
        ->assertRedirect('https://socialite.fake/google/authorize');
});

test('google callback creates and logs in a new user', function () {
    configureGoogleLogin();
    Mail::fake();
    fakeGoogleUser();

    $this->get(route('auth.google.callback'))->assertRedirect(route('home'));

    $this->assertAuthenticated();

    $user = User::where('email', 'google.user@yopmail.com')->firstOrFail();

    expect($user->google_id)->toBe('google-user-1')
        ->and($user->avatar_url)->toBe('https://example.com/avatar.jpg')
        ->and($user->mobile)->toBeNull()
        ->and($user->is_admin)->toBeFalse();

    Mail::assertQueued(WelcomeMail::class, 'google.user@yopmail.com');
});

test('google callback links an existing account by email', function () {
    configureGoogleLogin();
    Mail::fake();

    $user = User::factory()->create([
        'name' => 'Existing User',
        'email' => 'existing@yopmail.com',
    ]);

    fakeGoogleUser([
        'id' => 'google-existing',
        'email' => 'existing@yopmail.com',
    ]);

    $this->get(route('auth.google.callback'))->assertRedirect(route('home'));

    $this->assertAuthenticatedAs($user);

    $user->refresh();

    expect($user->google_id)->toBe('google-existing')
        ->and($user->name)->toBe('Existing User')
        ->and(User::where('email', 'existing@yopmail.com')->count())->toBe(1);

    Mail::assertNotQueued(WelcomeMail::class);
});

test('google callback rejects an unverified email', function () {
    configureGoogleLogin();
    Mail::fake();
    fakeGoogleUser(['email_verified' => false]);

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error');

    $this->assertGuest();
    $this->assertDatabaseMissing('users', ['email' => 'google.user@yopmail.com']);
    Mail::assertNotQueued(WelcomeMail::class);
});

test('google callback rejects an email linked to a different google account', function () {
    configureGoogleLogin();
    Mail::fake();

    $user = User::factory()->create([
        'email' => 'existing@yopmail.com',
        'google_id' => 'another-google-account',
    ]);

    fakeGoogleUser([
        'id' => 'google-existing',
        'email' => 'existing@yopmail.com',
    ]);

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error');

    $this->assertGuest();
    expect($user->fresh()->google_id)->toBe('another-google-account');
    Mail::assertNotQueued(WelcomeMail::class);
});

test('google callback redirects admins to the admin dashboard', function () {
    configureGoogleLogin();
    Mail::fake();

    $admin = User::factory()->create(['email' => 'admin@yopmail.com']);
    $admin->forceFill(['is_admin' => true])->save();

    fakeGoogleUser([
        'id' => 'google-admin',
        'email' => 'admin@yopmail.com',
    ]);

    $this->get(route('auth.google.callback'))->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticatedAs($admin);
});

test('google callback handles provider failures without logging in', function () {
    configureGoogleLogin();

    Socialite::fake('google', fn () => throw new RuntimeException('OAuth failed'));

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error');

    $this->assertGuest();
});
