<?php

use App\Enums\UserRole;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('authenticated user can fetch their profile via /api/auth/me', function () {
    $user = User::factory()->create([
        'name' => 'Charlie Officer',
        'email' => 'meofficer@example.com',
        'role' => UserRole::MeOfficer,
    ]);

    Sanctum::actingAs($user);

    $response = $this->getJson('/api/auth/me');

    $response->assertOk()
        ->assertJson([
            'user' => [
                'id' => $user->id,
                'name' => 'Charlie Officer',
                'email' => 'meofficer@example.com',
                'role' => UserRole::MeOfficer->value,
                'role_label' => 'M&E Officer',
            ],
        ]);
});

test('authenticated user can fetch their profile via /api/user alias', function () {
    $user = User::factory()->create([
        'name' => 'Diana OMDC',
        'email' => 'omdc@example.com',
        'role' => UserRole::Omdc,
    ]);

    Sanctum::actingAs($user);

    $response = $this->getJson('/api/user');

    $response->assertOk()
        ->assertJson([
            'user' => [
                'id' => $user->id,
                'name' => 'Diana OMDC',
                'email' => 'omdc@example.com',
                'role' => UserRole::Omdc->value,
                'role_label' => 'OMDC',
            ],
        ]);
});

test('unauthenticated request to /api/auth/me returns 401', function () {
    $response = $this->getJson('/api/auth/me');

    $response->assertUnauthorized();
});

test('authenticated user can logout and revoke token', function () {
    $user = User::factory()->create();
    $token = $user->createToken('logout-device')->plainTextToken;

    $response = $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson('/api/auth/logout');

    $response->assertOk()
        ->assertJson([
            'message' => 'Successfully logged out.',
        ]);

    expect($user->tokens()->count())->toBe(0);
});

test('roles endpoint lists all 8 available roles', function () {
    $response = $this->getJson('/api/auth/roles');

    $response->assertOk()
        ->assertJsonStructure([
            'roles' => [
                '*' => ['value', 'label'],
            ],
        ]);

    $roleValues = array_column($response->json('roles'), 'value');
    expect($roleValues)->toContain(
        'Admin',
        'moderator',
        'superadmin',
        'user',
        'comunity-champion',
        'm&e officer',
        'subcountydcs',
        'omdc'
    );
});
