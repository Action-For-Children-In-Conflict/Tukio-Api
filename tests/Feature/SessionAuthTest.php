<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('user can log in using session-based authentication', function () {
    $user = User::factory()->create([
        'email' => 'sessionuser@example.com',
        'password' => Hash::make('secret123'),
        'role' => UserRole::Admin,
    ]);

    $loginResponse = $this->postJson('/api/auth/login', [
        'email' => 'sessionuser@example.com',
        'password' => 'secret123',
    ]);

    $loginResponse->assertOk()
        ->assertJsonStructure([
            'message',
            'user' => ['id', 'name', 'email', 'role', 'role_label'],
        ]);

    $this->assertAuthenticatedAs($user);

    // Profile request without Bearer token relies on session cookie
    $meResponse = $this->getJson('/api/auth/me');
    $meResponse->assertOk()
        ->assertJson([
            'user' => [
                'email' => 'sessionuser@example.com',
                'role' => UserRole::Admin->value,
            ],
        ]);
});

test('user can register and be immediately authenticated in session', function () {
    $response = $this->postJson('/api/auth/register', [
        'name' => 'Session Register',
        'email' => 'sessionreg@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'moderator',
    ]);

    $response->assertCreated();

    $user = User::where('email', 'sessionreg@example.com')->first();
    expect($user)->not->toBeNull();
    $this->assertAuthenticatedAs($user);

    // Subsequent request is authenticated via session
    $this->getJson('/api/auth/me')
        ->assertOk()
        ->assertJson([
            'user' => [
                'email' => 'sessionreg@example.com',
                'role' => UserRole::Moderator->value,
            ],
        ]);
});

test('user can log out and terminate the session', function () {
    $user = User::factory()->create([
        'email' => 'logoutuser@example.com',
        'password' => Hash::make('password123'),
    ]);

    $this->postJson('/api/auth/login', [
        'email' => 'logoutuser@example.com',
        'password' => 'password123',
    ]);

    $this->assertAuthenticatedAs($user);

    $logoutResponse = $this->postJson('/api/auth/logout');
    $logoutResponse->assertOk()
        ->assertJson([
            'message' => 'Successfully logged out.',
        ]);

    $this->assertGuest('web');
});
