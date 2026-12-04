<?php

use App\Enums\ConsentFormStatus;
use App\Enums\DashboardReportType;
use App\Enums\UserRole;
use App\Models\ConsentForm;
use App\Models\Girl;
use App\Models\Location;
use App\Models\School;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('guests cannot access dashboard statistics', function () {
    $this->getJson('/api/dashboard/statistics')->assertUnauthorized();
    $this->getJson('/api/dashboard/statistics/pdf')->assertUnauthorized();
});

test('unauthorized roles cannot access dashboard statistics', function (UserRole $role) {
    Sanctum::actingAs(User::factory()->withRole($role)->create());

    $this->getJson('/api/dashboard/statistics')->assertForbidden();
    $this->getJson('/api/dashboard/statistics/pdf')->assertForbidden();
})->with([
    'standard user' => [UserRole::User],
    'moderator' => [UserRole::Moderator],
    'community champion' => [UserRole::CommunityChampion],
]);

test('monitoring roles can read statistics and download the overview pdf', function (UserRole $role) {
    Sanctum::actingAs(User::factory()->withRole($role)->create());

    $this->getJson('/api/dashboard/statistics')
        ->assertOk()
        ->assertJsonStructure([
            'data' => [
                'generated_at',
                'overview' => ['girls', 'champions', 'schools', 'locations', 'consent'],
                'beneficiaries' => ['by_location', 'by_school'],
                'champions' => ['workload', 'unassigned_girls'],
                'consent' => ['by_status', 'girls_without_consent', 'coverage_percentage'],
            ],
        ]);

    $response = $this->get('/api/dashboard/statistics/pdf');

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    expect(substr((string) $response->getContent(), 0, 5))->toBe('%PDF-');
    expect($response->headers->get('Content-Disposition'))->toContain('tukio-dashboard-overview-');
})->with([
    'admin' => [UserRole::Admin],
    'superadmin' => [UserRole::Superadmin],
    'm&e officer' => [UserRole::MeOfficer],
    'omdc' => [UserRole::Omdc],
    'sub-county dcs' => [UserRole::SubCountyDcs],
]);

test('statistics reflect beneficiaries assignments schools and consent compliance', function () {
    $admin = User::factory()->admin()->create();
    $champion = User::factory()->withRole(UserRole::CommunityChampion)->create(['name' => 'Jane Champion']);
    $location = Location::factory()->create([
        'location' => 'Rumuruti',
        'sub_county' => 'North',
    ]);
    $partnerSchool = School::factory()->forLocation($location)->partner()->create(['name' => 'Partner School']);
    $regularSchool = School::factory()->forLocation($location)->create(['name' => 'Regular School']);

    $activeAssigned = Girl::factory()
        ->forLocation($location)
        ->forSchool($partnerSchool)
        ->createdBy($admin)
        ->assignedTo($champion)
        ->create(['unique_code' => 'GRL-STAT-1']);

    $inactiveAssigned = Girl::factory()
        ->forLocation($location)
        ->forSchool($partnerSchool)
        ->createdBy($admin)
        ->assignedTo($champion)
        ->create([
            'unique_code' => 'GRL-STAT-2',
            'is_active' => false,
        ]);

    $activeUnassigned = Girl::factory()
        ->forLocation($location)
        ->forSchool($regularSchool)
        ->createdBy($admin)
        ->create([
            'unique_code' => 'GRL-STAT-3',
            'is_active' => true,
        ]);

    Girl::factory()->createdBy($admin)->create([
        'unique_code' => 'GRL-STAT-4',
        'is_active' => false,
    ]);

    ConsentForm::factory()->for($activeAssigned)->signed()->create([
        'uploaded_by' => $admin->id,
    ]);
    ConsentForm::factory()->for($inactiveAssigned)->create([
        'uploaded_by' => $admin->id,
    ]);

    Sanctum::actingAs($admin);

    $statistics = $this->getJson('/api/dashboard/statistics')
        ->assertOk()
        ->json('data');

    expect($statistics['overview']['girls'])->toMatchArray([
        'total' => 4,
        'active' => 2,
        'inactive' => 2,
        'assigned' => 2,
        'active_assigned' => 1,
        'unassigned' => 2,
        'recent_registrations' => 4,
    ]);
    expect($statistics['overview']['champions'])->toMatchArray([
        'total' => 1,
        'recent_assignments' => 2,
    ]);
    expect($statistics['overview']['schools'])->toMatchArray([
        'total' => 2,
        'partner' => 1,
    ]);
    expect($statistics['overview']['locations']['total'])->toBe(1);
    expect($statistics['overview']['consent'])->toMatchArray([
        'total' => 2,
        'signed' => 1,
        'unsigned' => 1,
        'girls_with_consent' => 2,
        'girls_without_consent' => 2,
        'coverage_percentage' => 50.0,
        'recent_uploads' => 2,
    ]);

    expect($statistics['beneficiaries']['by_location'][0])->toMatchArray([
        'name' => 'Rumuruti',
        'sub_county' => 'North',
        'girls_count' => 3,
    ]);
    expect($statistics['beneficiaries']['by_school'][0])->toMatchArray([
        'name' => 'Partner School',
        'is_partner' => true,
        'girls_count' => 2,
    ]);

    $championWorkload = collect($statistics['champions']['workload'])
        ->firstWhere('id', $champion->id);

    expect($championWorkload)->toMatchArray([
        'name' => 'Jane Champion',
        'assigned_girls_count' => 2,
        'active_assigned_girls_count' => 1,
    ]);
    expect($statistics['champions']['unassigned_girls'])->toBe(2);

    expect($statistics['consent']['by_status'])->toBe([
        [
            'status' => ConsentFormStatus::Signed->value,
            'label' => 'Signed',
            'count' => 1,
            'percentage' => 50,
        ],
        [
            'status' => ConsentFormStatus::Unsigned->value,
            'label' => 'Unsigned',
            'count' => 1,
            'percentage' => 50,
        ],
    ]);
});

test('each report type downloads a pdf with its own filename', function (DashboardReportType $type) {
    Sanctum::actingAs(User::factory()->admin()->create());

    $response = $this->get('/api/dashboard/statistics/pdf?type='.$type->value);

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    expect(substr((string) $response->getContent(), 0, 5))->toBe('%PDF-');
    expect($response->headers->get('Content-Disposition'))
        ->toContain('tukio-dashboard-'.$type->value.'-');
})->with([
    'all' => [DashboardReportType::All],
    'overview' => [DashboardReportType::Overview],
    'beneficiaries' => [DashboardReportType::Beneficiaries],
    'champions' => [DashboardReportType::Champions],
    'consent' => [DashboardReportType::Consent],
]);

test('pdf download validates the report type', function () {
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->getJson('/api/dashboard/statistics/pdf?type=unknown')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('type');
});

test('pdf template escapes user supplied names', function () {
    $admin = User::factory()->admin()->create();
    School::factory()->create(['name' => '<script>alert(1)</script> School']);

    Sanctum::actingAs($admin);

    $statistics = $this->getJson('/api/dashboard/statistics')->assertOk()->json('data');

    $html = view('pdf.dashboard', [
        'statistics' => $statistics,
        'reportType' => DashboardReportType::All,
        'sections' => ['overview', 'beneficiaries', 'champions', 'consent'],
        'generatedBy' => $admin->name,
    ])->render();

    expect($html)
        ->toContain('&lt;script&gt;alert(1)&lt;/script&gt; School')
        ->not->toContain('<script>alert(1)</script> School');
});
