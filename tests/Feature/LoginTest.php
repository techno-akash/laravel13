<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeAdmin(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['is_admin' => true])->save();

    return $admin;
}

test('login screen can be rendered', function () {
    $this->get('/login')->assertOk()->assertSee('Login');
});

test('a customer can log in and is redirected home', function () {
    $user = User::factory()->create(['email' => 'customer@example.com']);

    $this->post('/login', [
        'email' => 'customer@example.com',
        'password' => 'password',
    ])->assertRedirect(route('home'));

    $this->assertAuthenticatedAs($user);
});

test('an admin is redirected to the admin dashboard', function () {
    $admin = makeAdmin();

    $this->post('/login', [
        'email' => $admin->email,
        'password' => 'password',
    ])->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticatedAs($admin);
});

test('invalid credentials are rejected', function () {
    User::factory()->create(['email' => 'customer@example.com']);

    $this->post('/login', [
        'email' => 'customer@example.com',
        'password' => 'wrong-password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('a non admin user cannot access the admin area', function () {
    $this->actingAs(User::factory()->create())
        ->get('/admin')
        ->assertForbidden();
});
