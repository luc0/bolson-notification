<?php

use App\Domains\Members\Models\User;
use Illuminate\Support\Facades\Auth;

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
});

test('users can authenticate with their phone', function () {
    $user = User::factory()->create();

    $response = $this->post('/login', [
        'login' => $user->phone,
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('rentals.index', absolute: false));
});

test('users can authenticate with their alias', function () {
    $user = User::factory()->create(['phone' => null]);

    $this->post('/login', ['login' => " {$user->name} ", 'password' => 'password'])
        ->assertRedirect(route('rentals.index', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('signing in with a password always remembers the member', function () {
    $user = User::factory()->create();

    $this->post('/login', ['login' => $user->phone, 'password' => 'password'])
        ->assertCookie(Auth::guard()->getRecallerName());

    expect($user->fresh()->remember_token)->not->toBeNull();
});

test('a passkey-only member can not authenticate with the alias and no password', function () {
    $user = User::factory()->passkeyOnly()->create();

    $this->post('/login', ['login' => $user->name, 'password' => 'password'])
        ->assertSessionHasErrors('login');

    $this->assertGuest();
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post('/login', [
        'login' => $user->phone,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect('/');
});
