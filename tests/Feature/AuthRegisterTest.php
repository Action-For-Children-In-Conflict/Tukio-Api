<?php

use App\Enums\UserRole;
use App\Models\User;

test('a new user can register successfully with default role', function () {
    $response = $this->postJson('/api/auth/register', [
        'name' => 'Alice Doe',
        'email' => 'alice@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertCreated()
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
            'user' => [
                'name' => 'Alice Doe',
                'email' => 'alice@example.com',
                'role' => UserRole::User->value,
            ],
        ]);

    $this->assertDatabaseHas('users', [
        'email' => 'alice@example.com',
        'role' => UserRole::User->value,
    ]);
});

test('a user can register with a specific allowed role', function () {
    $response = $this->postJson('/api/auth/register', [
        'name' => 'Bob Champion',
        'email' => 'bob@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'comunity-champion',
    ]);

    $response->assertCreated()
        ->assertJson([
            'user' => [
                'role' => UserRole::CommunityChampion->value,
                'role_label' => 'Community Champion',
            ],
        ]);
});

test('registration rejects duplicate emails', function () {
    User::factory()->create(['email' => 'duplicate@example.com']);

    $response = $this->postJson('/api/auth/register', [
        'name' => 'Duplicate User',
        'email' => 'duplicate@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);
});

test('registration requires password confirmation', function () {
    $response = $this->postJson('/api/auth/register', [
        'name' => 'No Match',
        'email' => 'nomatch@example.com',
        'password' => 'password123',
        'password_confirmation' => 'mismatch',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['password']);
});

test('registration rejects invalid roles', function () {
    $response = $this->postJson('/api/auth/register', [
        'name' => 'Invalid Role',
        'email' => 'invalidrole@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'galactic-emperor',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['role']);
});
