<?php

use App\Enums\UserRole;
use App\Models\Girl;
use App\Models\Location;
use App\Models\School;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('guests cannot access girls endpoints', function () {
    $this->getJson('/api/girls')->assertUnauthorized();
    $this->postJson('/api/girls', [])->assertUnauthorized();
});

test('unauthorized roles cannot access girls endpoints', function () {
    Sanctum::actingAs(User::factory()->withRole(UserRole::User)->create());

    $this->getJson('/api/girls')->assertForbidden();
    $this->postJson('/api/girls', [
        'unique_code' => 'GRL-0001',
        'first_name' => 'Jane',
        'last_name' => 'Doe',
        'parent_name' => 'Parent',
        'parent_phonenumber' => '0700000000',
    ])->assertForbidden();
});

test('community champion can create and fully manage only girls she added', function () {
    $champion = User::factory()->withRole(UserRole::CommunityChampion)->create();
    $otherChampion = User::factory()->withRole(UserRole::CommunityChampion)->create();
    $location = Location::factory()->create();
    $school = School::factory()->forLocation($location)->create();

    Sanctum::actingAs($champion);

    $response = $this->postJson('/api/girls', [
        'unique_code' => 'GRL-1001',
        'first_name' => 'Amina',
        'last_name' => 'Wanjiru',
        'location_id' => $location->id,
        'school_id' => $school->id,
        'parent_name' => 'Mary Wanjiru',
        'parent_phonenumber' => '0712345678',
    ]);

    $response->assertCreated()
        ->assertJsonPath('message', 'Girl created successfully.')
        ->assertJsonPath('data.unique_code', 'GRL-1001')
        ->assertJsonPath('data.created_by', $champion->id)
        ->assertJsonPath('data.champion_id', $champion->id)
        ->assertJsonPath('data.is_active', true)
        ->assertJsonPath('data.assigned_by', $champion->id)
        ->assertJsonPath('data.location.id', $location->id)
        ->assertJsonPath('data.school.id', $school->id)
        ->assertJsonPath('data.creator.id', $champion->id)
        ->assertJsonPath('data.champion.id', $champion->id);

    $girl = Girl::query()->firstOrFail();

    $this->getJson('/api/girls')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $girl->id);

    $this->getJson("/api/girls/{$girl->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $girl->id);

    $this->patchJson("/api/girls/{$girl->id}", [
        'first_name' => 'Amina Updated',
        'parent_phonenumber' => '0799999999',
    ])->assertOk()
        ->assertJsonPath('message', 'Girl updated successfully.')
        ->assertJsonPath('data.first_name', 'Amina Updated')
        ->assertJsonPath('data.parent_phonenumber', '0799999999');

    $this->deleteJson("/api/girls/{$girl->id}")
        ->assertOk()
        ->assertJsonPath('message', 'Girl deleted successfully.');

    $this->assertDatabaseMissing('girls', ['id' => $girl->id]);

    $foreignGirl = Girl::factory()->createdBy($otherChampion)->create();

    $this->getJson('/api/girls')
        ->assertOk()
        ->assertJsonCount(0, 'data');

    $this->getJson("/api/girls/{$foreignGirl->id}")->assertForbidden();
    $this->patchJson("/api/girls/{$foreignGirl->id}", ['first_name' => 'Nope'])->assertForbidden();
    $this->deleteJson("/api/girls/{$foreignGirl->id}")->assertForbidden();
});

test('omdc and sub-county dcs can view all girls but cannot manage them', function (UserRole $role) {
    $champion = User::factory()->withRole(UserRole::CommunityChampion)->create();
    Girl::factory()->createdBy($champion)->count(2)->create();

    Sanctum::actingAs(User::factory()->withRole($role)->create());

    $girl = Girl::query()->firstOrFail();

    $this->getJson('/api/girls')
        ->assertOk()
        ->assertJsonCount(2, 'data');

    $this->getJson("/api/girls/{$girl->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $girl->id);

    $this->postJson('/api/girls', [
        'unique_code' => 'GRL-NOPE',
        'first_name' => 'No',
        'last_name' => 'Access',
        'parent_name' => 'Parent',
        'parent_phonenumber' => '0700000000',
    ])->assertForbidden();

    $this->patchJson("/api/girls/{$girl->id}", ['first_name' => 'Nope'])->assertForbidden();
    $this->deleteJson("/api/girls/{$girl->id}")->assertForbidden();
})->with([
    'omdc' => [UserRole::Omdc],
    'sub-county dcs' => [UserRole::SubCountyDcs],
]);

test('moderator can view and fully manage all girls', function () {
    $champion = User::factory()->withRole(UserRole::CommunityChampion)->create();
    $girl = Girl::factory()->createdBy($champion)->create(['unique_code' => 'GRL-2001']);

    Sanctum::actingAs(User::factory()->withRole(UserRole::Moderator)->create());

    $this->getJson('/api/girls')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.unique_code', 'GRL-2001');

    $this->postJson('/api/girls', [
        'unique_code' => 'GRL-2002',
        'first_name' => 'Moderator',
        'last_name' => 'Added',
        'parent_name' => 'Parent',
        'parent_phonenumber' => '0711111111',
    ])->assertCreated();

    $this->patchJson("/api/girls/{$girl->id}", ['last_name' => 'Updated'])
        ->assertOk()
        ->assertJsonPath('data.last_name', 'Updated');

    $this->deleteJson("/api/girls/{$girl->id}")
        ->assertOk();
});

test('girls index supports filters and returns expected structure', function () {
    $champion = User::factory()->withRole(UserRole::CommunityChampion)->create();
    $location = Location::factory()->create();
    $school = School::factory()->forLocation($location)->create();

    Girl::factory()->createdBy($champion)->forLocation($location)->forSchool($school)->create([
        'unique_code' => 'GRL-FIND-1',
        'first_name' => 'Faith',
        'last_name' => 'Cherono',
    ]);
    Girl::factory()->createdBy($champion)->create([
        'unique_code' => 'GRL-OTHER',
        'first_name' => 'Mary',
        'last_name' => 'Akinyi',
    ]);

    Sanctum::actingAs(User::factory()->withRole(UserRole::Moderator)->create());

    $this->getJson('/api/girls')
        ->assertOk()
        ->assertJsonStructure([
            'data' => [
                '*' => [
                    'id', 'unique_code', 'first_name', 'last_name',
                    'location_id', 'school_id', 'parent_name', 'parent_phonenumber',
                    'created_by', 'champion_id', 'is_active', 'assigned_by', 'assigned_at',
                    'location', 'school', 'creator', 'champion', 'created_at', 'updated_at',
                ],
            ],
            'links',
            'meta' => ['current_page', 'per_page', 'total', 'last_page'],
        ]);

    $this->getJson("/api/girls?location_id={$location->id}")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.unique_code', 'GRL-FIND-1');

    $this->getJson("/api/girls?school_id={$school->id}")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.unique_code', 'GRL-FIND-1');

    $this->getJson('/api/girls?search=cher')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.last_name', 'Cherono');
});

test('girl creation validates required fields, uniqueness and foreign keys', function () {
    Sanctum::actingAs(User::factory()->withRole(UserRole::Moderator)->create());

    Girl::factory()->create(['unique_code' => 'GRL-DUP']);

    $this->postJson('/api/girls', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['unique_code', 'first_name', 'last_name', 'parent_name', 'parent_phonenumber']);

    $this->postJson('/api/girls', [
        'unique_code' => 'GRL-DUP',
        'first_name' => 'Dup',
        'last_name' => 'Girl',
        'parent_name' => 'Parent',
        'parent_phonenumber' => '0700000000',
    ])->assertUnprocessable()->assertJsonValidationErrors(['unique_code']);

    $this->postJson('/api/girls', [
        'unique_code' => 'GRL-BADFK',
        'first_name' => 'Bad',
        'last_name' => 'Fk',
        'parent_name' => 'Parent',
        'parent_phonenumber' => '0700000000',
        'location_id' => 999999,
        'school_id' => 999999,
    ])->assertUnprocessable()->assertJsonValidationErrors(['location_id', 'school_id']);
});

test('an unknown girl returns not found for an authorized viewer', function () {
    Sanctum::actingAs(User::factory()->withRole(UserRole::Moderator)->create());

    $this->getJson('/api/girls/999')->assertNotFound();
});

test('admin can assign and unassign a girl to a champion', function () {
    $admin = User::factory()->admin()->create();
    $champion = User::factory()->withRole(UserRole::CommunityChampion)->create();
    $otherChampion = User::factory()->withRole(UserRole::CommunityChampion)->create();
    $girl = Girl::factory()->createdBy($admin)->create(['unique_code' => 'GRL-ASSIGN-1']);

    Sanctum::actingAs($admin);

    $this->patchJson("/api/girls/{$girl->id}/champion", [
        'champion_id' => $champion->id,
    ])->assertOk()
        ->assertJsonPath('message', 'Champion assigned successfully.')
        ->assertJsonPath('data.champion_id', $champion->id)
        ->assertJsonPath('data.is_active', true)
        ->assertJsonPath('data.assigned_by', $admin->id)
        ->assertJsonPath('data.champion.id', $champion->id);

    $this->assertDatabaseHas('girls', [
        'id' => $girl->id,
        'champion_id' => $champion->id,
        'is_active' => true,
        'assigned_by' => $admin->id,
    ]);

    Sanctum::actingAs($champion);

    $this->getJson('/api/girls')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $girl->id);

    $this->getJson("/api/girls/{$girl->id}")->assertOk();

    Sanctum::actingAs($otherChampion);

    $this->getJson('/api/girls')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson("/api/girls/{$girl->id}")->assertForbidden();

    Sanctum::actingAs($admin);

    $this->patchJson("/api/girls/{$girl->id}/champion", [
        'champion_id' => null,
    ])->assertOk()
        ->assertJsonPath('message', 'Girl unassigned from champion successfully.')
        ->assertJsonPath('data.champion_id', null)
        ->assertJsonPath('data.is_active', false);

    Sanctum::actingAs($champion);

    $this->getJson('/api/girls')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson("/api/girls/{$girl->id}")->assertForbidden();
});

test('only admins and superadmins can assign champions', function (UserRole $role) {
    $admin = User::factory()->admin()->create();
    $champion = User::factory()->withRole(UserRole::CommunityChampion)->create();
    $girl = Girl::factory()->createdBy($admin)->create(['unique_code' => 'GRL-ASSIGN-ROLE']);

    Sanctum::actingAs(User::factory()->withRole($role)->create());

    $this->patchJson("/api/girls/{$girl->id}/champion", [
        'champion_id' => $champion->id,
    ])->assertForbidden();
})->with([
    'moderator' => [UserRole::Moderator],
    'champion' => [UserRole::CommunityChampion],
    'omdc' => [UserRole::Omdc],
]);

test('champion assignment validates that the target user is a champion', function () {
    $admin = User::factory()->admin()->create();
    $girl = Girl::factory()->createdBy($admin)->create(['unique_code' => 'GRL-ASSIGN-VALID']);
    $regularUser = User::factory()->create();

    Sanctum::actingAs($admin);

    $this->patchJson("/api/girls/{$girl->id}/champion", [
        'champion_id' => $regularUser->id,
    ])->assertUnprocessable()->assertJsonValidationErrors(['champion_id']);

    $this->patchJson("/api/girls/{$girl->id}/champion", [
        'champion_id' => 999999,
    ])->assertUnprocessable()->assertJsonValidationErrors(['champion_id']);
});

test('champion cannot access a girl whose assignment is inactive', function () {
    $admin = User::factory()->admin()->create();
    $champion = User::factory()->withRole(UserRole::CommunityChampion)->create();
    $girl = Girl::factory()->createdBy($admin)->assignedTo($champion, $admin)->create([
        'unique_code' => 'GRL-ASSIGN-INACTIVE',
        'is_active' => false,
    ]);

    Sanctum::actingAs($champion);

    $this->getJson('/api/girls')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson("/api/girls/{$girl->id}")->assertForbidden();
    $this->patchJson("/api/girls/{$girl->id}", ['first_name' => 'Nope'])->assertForbidden();
});
