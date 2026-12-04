<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('a user can login with valid email and password', function () {
    $user = User::factory()->create([
        'email' => 'loginuser@example.com',
        'password' => Hash::make('secret123'),
        'role' => UserRole::Admin,
    ]);

    $response = $this->postJson('/api/auth/login', [
        'email' => 'loginuser@example.com',
        'password' => 'secret123',
        'device_name' => 'vue-spa-test',
    ]);

    $response->assertOk()
        ->assertJsonStructure([
            'message',
            'token',
            'token_type',
            'user' => [
                'id',
                'name',
                'email',
                'role',
                'role_label',
            ],
        ])
        ->assertJson([
            'message' => 'Login successful.',
            'token_type' => 'Bearer',
            'user' => [
                'email' => 'loginuser@example.com',
                'role' => UserRole::Admin->value,
                'role_label' => 'Admin',
            ],
        ]);

    expect($response->json('token'))->not->toBeEmpty();
});

test('login fails with wrong password', function () {
    User::factory()->create([
        'email' => 'wrongpass@example.com',
        'password' => Hash::make('correct-password'),
    ]);

    $response = $this->postJson('/api/auth/login', [
        'email' => 'wrongpass@example.com',
        'password' => 'incorrect-password',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);
});

test('login fails when user does not exist', function () {
    $response = $this->postJson('/api/auth/login', [
        'email' => 'ghost@example.com',
        'password' => 'password123',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);
});
