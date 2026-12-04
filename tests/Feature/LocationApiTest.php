<?php

use App\Models\Location;

test('locations index returns a paginated list ordered by hierarchy', function () {
    Location::factory()->create([
        'county' => 'Laikipia',
        'sub_county' => 'Laikipia North',
        'division' => 'Mukogodo',
        'location' => 'Ilpolei',
        'sub_locations' => ['Ilpolei'],
    ]);
    Location::factory()->create([
        'county' => 'Laikipia',
        'sub_county' => 'Laikipia East',
        'division' => 'Central',
        'location' => 'Nanyuki',
        'sub_locations' => ['Majengo', 'Thingithu'],
    ]);

    $response = $this->getJson('/api/locations');

    $response->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.location', 'Nanyuki')
        ->assertJsonPath('data.0.sub_locations', ['Majengo', 'Thingithu'])
        ->assertJsonPath('data.0.label', 'Laikipia › Laikipia East › Central › Nanyuki')
        ->assertJsonStructure([
            'data' => [
                '*' => ['id', 'county', 'sub_county', 'division', 'location', 'sub_locations', 'label', 'created_at', 'updated_at'],
            ],
            'links',
            'meta' => ['current_page', 'per_page', 'total', 'last_page'],
        ]);
});

test('locations index filters by hierarchy columns case-insensitively', function () {
    Location::factory()->create(['county' => 'Laikipia', 'sub_county' => 'Laikipia North', 'location' => 'Ilpolei']);
    Location::factory()->create(['county' => 'Laikipia', 'sub_county' => 'Laikipia East', 'location' => 'Nanyuki']);
    Location::factory()->create(['county' => 'Nyeri', 'sub_county' => 'Nyeri Central', 'location' => 'Kiganjo']);

    $this->getJson('/api/locations?county=laikipia')
        ->assertOk()
        ->assertJsonCount(2, 'data');

    $this->getJson('/api/locations?county=Laikipia&sub_county=Laikipia%20North')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.location', 'Ilpolei');
});

test('locations index searches across hierarchy and sub-locations', function () {
    Location::factory()->create(['county' => 'Laikipia', 'location' => 'Nanyuki', 'sub_locations' => ['Majengo']]);
    Location::factory()->create(['county' => 'Nyeri', 'location' => 'Kiganjo', 'sub_locations' => ['Rware']]);

    $this->getJson('/api/locations?search=majengo')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.location', 'Nanyuki');
});

test('locations index caps the page size', function () {
    $this->getJson('/api/locations?per_page=500')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['per_page']);
});

test('a single location can be retrieved', function () {
    $location = Location::factory()->create([
        'county' => 'Laikipia',
        'sub_county' => 'Laikipia West',
        'division' => 'Ol-moran',
        'location' => 'Kirima',
        'sub_locations' => ['Ndonyoloip', 'Githima'],
    ]);

    $this->getJson("/api/locations/{$location->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $location->id)
        ->assertJsonPath('data.location', 'Kirima')
        ->assertJsonPath('data.sub_locations', ['Ndonyoloip', 'Githima']);
});

test('an unknown location returns not found', function () {
    $this->getJson('/api/locations/999')->assertNotFound();
});

test('location options return distinct cascading filter values', function () {
    Location::factory()->create(['county' => 'Laikipia', 'sub_county' => 'Laikipia North', 'division' => 'Mukogodo', 'location' => 'Ilpolei']);
    Location::factory()->create(['county' => 'Laikipia', 'sub_county' => 'Laikipia East', 'division' => 'Central', 'location' => 'Nanyuki']);
    Location::factory()->create(['county' => 'Nyeri', 'sub_county' => 'Nyeri Central', 'division' => 'Kiganjo', 'location' => 'Kiganjo']);

    $this->getJson('/api/locations/options')
        ->assertOk()
        ->assertJsonPath('data.counties', ['Laikipia', 'Nyeri'])
        ->assertJsonPath('data.sub_counties', ['Laikipia East', 'Laikipia North', 'Nyeri Central']);

    $this->getJson('/api/locations/options?county=Laikipia')
        ->assertOk()
        ->assertJsonPath('data.sub_counties', ['Laikipia East', 'Laikipia North'])
        ->assertJsonPath('data.divisions', ['Central', 'Mukogodo']);
});
