<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('registration screen can be rendered', function () {
    $this->get('/register')->assertOk()->assertSee('Register');
});

test('a user can register and is logged in', function () {
    $response = $this->post('/register', [
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'mobile' => '9876543210',
        'password' => 'secret123',
        'password_confirmation' => 'secret123',
    ]);

    $response->assertRedirect(route('home'));
    $this->assertAuthenticated();
    $this->assertDatabaseHas('users', [
        'email' => 'john@example.com',
        'mobile' => '9876543210',
    ]);

    $user = User::where('email', 'john@example.com')->firstOrFail();

    expect($user->is_admin)->toBeFalse()
        ->and($user->password)->not->toBe('secret123')
        ->and(Hash::check('secret123', $user->password))->toBeTrue();
});

test('registration normalizes the email address', function () {
    $this->post('/register', [
        'name' => 'John Doe',
        'email' => '  JOHN@Example.COM ',
        'mobile' => '9876543210',
        'password' => 'secret123',
        'password_confirmation' => 'secret123',
    ]);

    $this->assertDatabaseHas('users', ['email' => 'john@example.com']);
});

test('registration fails with a duplicate email', function () {
    User::factory()->create(['email' => 'john@example.com']);

    $this->post('/register', [
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'mobile' => '9876543210',
        'password' => 'secret123',
        'password_confirmation' => 'secret123',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('password must be confirmed', function () {
    $this->post('/register', [
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'mobile' => '9876543210',
        'password' => 'secret123',
        'password_confirmation' => 'wrong-password',
    ])->assertSessionHasErrors('password');

    $this->assertDatabaseMissing('users', ['email' => 'john@example.com']);
});

test('password must meet the minimum requirements', function () {
    $this->post('/register', [
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'mobile' => '9876543210',
        'password' => 'abc',
        'password_confirmation' => 'abc',
    ])->assertSessionHasErrors('password');

    $this->assertDatabaseMissing('users', ['email' => 'john@example.com']);
});

test('registration is rejected when the honeypot field is filled', function () {
    $this->post('/register', [
        'name' => 'Spam Bot',
        'email' => 'bot@example.com',
        'mobile' => '9876543210',
        'password' => 'secret123',
        'password_confirmation' => 'secret123',
        'website' => 'http://spam.example',
    ])->assertSessionHasErrors('website');

    $this->assertDatabaseMissing('users', ['email' => 'bot@example.com']);
});

test('registration is rate limited after too many attempts', function () {
    $payload = [
        'name' => 'John Doe',
        'email' => 'not-an-email',
        'mobile' => '9876543210',
        'password' => 'secret123',
        'password_confirmation' => 'secret123',
    ];

    foreach (range(1, 5) as $ignored) {
        $this->post('/register', $payload)->assertSessionHasErrors('email');
    }

    $this->post('/register', $payload)->assertStatus(429);
});

test('an authenticated user can log out', function () {
    $this->actingAs(User::factory()->create())
        ->post('/logout')
        ->assertRedirect(route('home'));

    $this->assertGuest();
});

test('guests are redirected to login from protected pages', function () {
    $this->get('/admin')->assertRedirect(route('login'));
});
