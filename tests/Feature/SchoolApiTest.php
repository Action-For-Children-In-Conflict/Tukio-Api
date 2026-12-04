<?php

use App\Enums\UserRole;
use App\Models\Location;
use App\Models\School;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('schools index returns a paginated list ordered by hierarchy and name', function () {
    $central = Location::factory()->create(['county' => 'Laikipia', 'sub_county' => 'Laikipia Central', 'division' => 'Munyaka', 'location' => 'Ngobit', 'sub_locations' => ['Kariguini']]);
    $east = Location::factory()->create(['county' => 'Laikipia', 'sub_county' => 'Laikipia East', 'division' => 'Central', 'location' => 'Nanyuki', 'sub_locations' => ['Majengo']]);

    School::factory()->forLocation($east)->create(['name' => 'NANYUKI DEB']);
    School::factory()->forLocation($central)->create(['name' => 'NGOBIT PRIMARY']);

    $this->getJson('/api/schools')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.name', 'NGOBIT PRIMARY')
        ->assertJsonPath('data.0.location.id', $central->id)
        ->assertJsonPath('data.1.name', 'NANYUKI DEB')
        ->assertJsonStructure([
            'data' => [
                '*' => ['id', 'name', 'county', 'sub_county', 'location_id', 'is_partner', 'location', 'created_at', 'updated_at'],
            ],
            'links',
            'meta' => ['current_page', 'per_page', 'total', 'last_page'],
        ]);
});

test('schools index filters by hierarchy, location and name search', function () {
    $north = Location::factory()->create(['county' => 'Laikipia', 'sub_county' => 'Laikipia North', 'division' => 'Kirimon', 'location' => 'Kimanjo', 'sub_locations' => ['Tula']]);
    $west = Location::factory()->create(['county' => 'Laikipia', 'sub_county' => 'Laikipia West', 'division' => 'Sipili', 'location' => 'Sipili', 'sub_locations' => ['Dimcom']]);

    School::factory()->forLocation($north)->create(['name' => 'KIMANJO PRIMARY']);
    School::factory()->forLocation($west)->create(['name' => 'SIPILI PRIMARY']);
    School::factory()->forLocation($west)->create(['name' => 'SIPILI SCHOOL FOR THE DEAF']);

    $this->getJson('/api/schools?county=laikipia&sub_county=Laikipia%20West')
        ->assertOk()
        ->assertJsonCount(2, 'data');

    $this->getJson("/api/schools?location_id={$north->id}")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'KIMANJO PRIMARY');

    $this->getJson('/api/schools?search=deaf')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'SIPILI SCHOOL FOR THE DEAF');
});

test('schools can be filtered by partner status', function () {
    School::factory()->partner()->create(['name' => 'PARTNER SCHOOL']);
    School::factory()->create(['name' => 'ORDINARY SCHOOL']);

    $this->getJson('/api/schools?is_partner=1')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'PARTNER SCHOOL')
        ->assertJsonPath('data.0.is_partner', true);

    $this->getJson('/api/schools?is_partner=0')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'ORDINARY SCHOOL')
        ->assertJsonPath('data.0.is_partner', false);
});

test('a single school can be retrieved', function () {
    $school = School::factory()->create(['name' => 'BAHATI PRIMARY SCHOOL']);

    $this->getJson("/api/schools/{$school->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $school->id)
        ->assertJsonPath('data.name', 'BAHATI PRIMARY SCHOOL')
        ->assertJsonPath('data.location', null);
});

test('an unknown school returns not found', function () {
    $this->getJson('/api/schools/999')->assertNotFound();
});

test('guests cannot create schools', function () {
    $this->postJson('/api/schools', [
        'name' => 'NEW SCHOOL',
        'county' => 'Laikipia',
        'sub_county' => 'Laikipia Central',
    ])->assertUnauthorized();
});

test('non-admin users cannot create schools', function () {
    Sanctum::actingAs(User::factory()->withRole(UserRole::User)->create());

    $this->postJson('/api/schools', [
        'name' => 'NEW SCHOOL',
        'county' => 'Laikipia',
        'sub_county' => 'Laikipia Central',
    ])->assertForbidden();
});

test('an admin can create a school linked to a location', function () {
    Sanctum::actingAs(User::factory()->admin()->create());

    $location = Location::factory()->create(['county' => 'Laikipia', 'sub_county' => 'Laikipia North', 'division' => 'Mukogodo', 'location' => 'Ilpolei', 'sub_locations' => ['Ilpolei']]);

    $response = $this->postJson('/api/schools', [
        'name' => 'IL POLEI',
        'county' => 'Laikipia',
        'sub_county' => 'Laikipia North',
        'location_id' => $location->id,
        'is_partner' => true,
    ]);

    $response->assertCreated()
        ->assertJsonPath('message', 'School created successfully.')
        ->assertJsonPath('data.name', 'IL POLEI')
        ->assertJsonPath('data.is_partner', true)
        ->assertJsonPath('data.location.id', $location->id);

    $this->assertDatabaseHas('schools', [
        'name' => 'IL POLEI',
        'county' => 'Laikipia',
        'sub_county' => 'Laikipia North',
        'location_id' => $location->id,
        'is_partner' => true,
    ]);
});

test('school creation validates uniqueness and location hierarchy', function () {
    Sanctum::actingAs(User::factory()->admin()->create());

    $location = Location::factory()->create(['county' => 'Laikipia', 'sub_county' => 'Laikipia East']);
    School::factory()->create(['name' => 'NANYUKI DEB', 'county' => 'Laikipia', 'sub_county' => 'Laikipia East']);

    $this->postJson('/api/schools', [
        'name' => 'NANYUKI DEB',
        'county' => 'Laikipia',
        'sub_county' => 'Laikipia East',
    ])->assertUnprocessable()->assertJsonValidationErrors(['name']);

    $this->postJson('/api/schools', [
        'name' => 'MISMATCHED',
        'county' => 'Laikipia',
        'sub_county' => 'Laikipia West',
        'location_id' => $location->id,
    ])->assertUnprocessable()->assertJsonValidationErrors(['location_id']);

    $this->postJson('/api/schools', [
        'name' => 'NO NAME',
        'county' => 'Laikipia',
        'sub_county' => 'Laikipia East',
        'location_id' => 999,
    ])->assertUnprocessable()->assertJsonValidationErrors(['location_id']);
});

test('an admin can update a school', function () {
    Sanctum::actingAs(User::factory()->admin()->create());

    $school = School::factory()->create(['name' => 'OLD NAME', 'county' => 'Laikipia', 'sub_county' => 'Laikipia Central']);

    $this->patchJson("/api/schools/{$school->id}", [
        'name' => 'NEW NAME',
        'sub_county' => 'Laikipia East',
        'is_partner' => true,
    ])->assertOk()
        ->assertJsonPath('message', 'School updated successfully.')
        ->assertJsonPath('data.name', 'NEW NAME')
        ->assertJsonPath('data.sub_county', 'Laikipia East')
        ->assertJsonPath('data.is_partner', true);

    $this->assertDatabaseHas('schools', [
        'id' => $school->id,
        'name' => 'NEW NAME',
        'sub_county' => 'Laikipia East',
        'is_partner' => true,
    ]);
});

test('updating a school rejects a location outside its hierarchy', function () {
    Sanctum::actingAs(User::factory()->admin()->create());

    $school = School::factory()->create(['county' => 'Laikipia', 'sub_county' => 'Laikipia Central']);
    $location = Location::factory()->create(['county' => 'Laikipia', 'sub_county' => 'Laikipia West']);

    $this->patchJson("/api/schools/{$school->id}", [
        'location_id' => $location->id,
    ])->assertUnprocessable()->assertJsonValidationErrors(['location_id']);
});

test('an admin can delete a school', function () {
    Sanctum::actingAs(User::factory()->admin()->create());

    $school = School::factory()->create();

    $this->deleteJson("/api/schools/{$school->id}")
        ->assertOk()
        ->assertJsonPath('message', 'School deleted successfully.');

    $this->assertDatabaseMissing('schools', ['id' => $school->id]);
});
