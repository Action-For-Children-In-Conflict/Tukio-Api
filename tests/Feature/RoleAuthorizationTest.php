<?php

use App\Enums\UserRole;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('admin can access admin-only endpoint', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    Sanctum::actingAs($admin);

    $response = $this->getJson('/api/roles/admin-only');

    $response->assertOk()
        ->assertJson([
            'message' => 'Welcome to the Administrator portal.',
        ]);
});

test('superadmin can access admin-only endpoint', function () {
    $superadmin = User::factory()->superadmin()->create();
    Sanctum::actingAs($superadmin);

    $response = $this->getJson('/api/roles/admin-only');

    $response->assertOk();
});

test('regular user is forbidden from admin-only endpoint', function () {
    $user = User::factory()->withRole(UserRole::User)->create();
    Sanctum::actingAs($user);

    $response = $this->getJson('/api/roles/admin-only');

    $response->assertForbidden()
        ->assertJsonStructure(['message', 'required_roles', 'current_role']);
});

test('moderator can access moderator-only endpoint', function () {
    $moderator = User::factory()->withRole(UserRole::Moderator)->create();
    Sanctum::actingAs($moderator);

    $response = $this->getJson('/api/roles/moderator-only');

    $response->assertOk()
        ->assertJson([
            'message' => 'Welcome to the Moderator portal.',
        ]);
});

test('community champion can access community-champion endpoint', function () {
    $champion = User::factory()->withRole(UserRole::CommunityChampion)->create();
    Sanctum::actingAs($champion);

    $response = $this->getJson('/api/roles/community-champion-only');

    $response->assertOk()
        ->assertJson([
            'message' => 'Welcome to the Community Champion portal.',
        ]);
});

test('m&e officer can access me-officer endpoint', function () {
    $meOfficer = User::factory()->withRole(UserRole::MeOfficer)->create();
    Sanctum::actingAs($meOfficer);

    $response = $this->getJson('/api/roles/me-officer-only');

    $response->assertOk()
        ->assertJson([
            'message' => 'Welcome to the M&E (Monitoring & Evaluation) Officer portal.',
        ]);
});

test('subcountydcs can access subcountydcs endpoint', function () {
    $subCounty = User::factory()->withRole(UserRole::SubCountyDcs)->create();
    Sanctum::actingAs($subCounty);

    $response = $this->getJson('/api/roles/subcountydcs-only');

    $response->assertOk()
        ->assertJson([
            'message' => 'Welcome to the Sub-County DCS portal.',
        ]);
});

test('omdc can access omdc endpoint', function () {
    $omdc = User::factory()->withRole(UserRole::Omdc)->create();
    Sanctum::actingAs($omdc);

    $response = $this->getJson('/api/roles/omdc-only');

    $response->assertOk()
        ->assertJson([
            'message' => 'Welcome to the OMDC portal.',
        ]);
});

test('unauthenticated request to role endpoint returns 401', function () {
    $response = $this->getJson('/api/roles/admin-only');

    $response->assertUnauthorized();
});
