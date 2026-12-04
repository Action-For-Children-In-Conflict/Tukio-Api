<?php

use App\Enums\ConsentFormStatus;
use App\Enums\UserRole;
use App\Models\ConsentForm;
use App\Models\Girl;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\Sanctum;

test('guests cannot access consent form endpoints', function () {
    $this->getJson('/api/consent-forms')->assertUnauthorized();
    $this->postJson('/api/consent-forms', [])->assertUnauthorized();
    $this->getJson('/api/consent-forms/1')->assertUnauthorized();
});

test('unauthorized roles cannot access consent forms even with a signed download url', function (UserRole $role) {
    Sanctum::actingAs(User::factory()->withRole($role)->create());

    $consentForm = ConsentForm::factory()->create();
    $signedUrl = URL::temporarySignedRoute(
        'api.consent-forms.download',
        now()->addMinutes(10),
        ['consentForm' => $consentForm->id],
    );

    $this->getJson('/api/consent-forms')->assertForbidden();
    $this->getJson("/api/consent-forms/{$consentForm->id}")->assertForbidden();
    $this->post('/api/consent-forms', [])->assertForbidden();
    $this->patch("/api/consent-forms/{$consentForm->id}", [])->assertForbidden();
    $this->deleteJson("/api/consent-forms/{$consentForm->id}")->assertForbidden();
    $this->getJson($signedUrl)->assertForbidden();
})->with([
    'standard user' => [UserRole::User],
    'moderator' => [UserRole::Moderator],
    'community champion' => [UserRole::CommunityChampion],
    'omdc' => [UserRole::Omdc],
    'sub-county dcs' => [UserRole::SubCountyDcs],
    'm&e officer' => [UserRole::MeOfficer],
]);

test('admins can list show upload update and delete consent forms', function (UserRole $role) {
    Storage::fake('private');

    $admin = User::factory()->withRole($role)->create();
    $girl = Girl::factory()->create(['unique_code' => 'GRL-CONSENT-1']);

    Sanctum::actingAs($admin);

    $response = $this->post('/api/consent-forms', [
        'girl_id' => $girl->id,
        'file' => UploadedFile::fake()->createWithContent('consent.pdf', '%PDF-1.4'),
        'status' => ConsentFormStatus::Unsigned->value,
    ]);

    $response->assertCreated()
        ->assertJsonPath('message', 'Consent form uploaded successfully.')
        ->assertJsonPath('data.girl_id', $girl->id)
        ->assertJsonPath('data.uploaded_by', $admin->id)
        ->assertJsonPath('data.original_name', 'consent.pdf')
        ->assertJsonPath('data.mime_type', 'application/pdf')
        ->assertJsonPath('data.status', 'unsigned')
        ->assertJsonPath('data.status_label', 'Unsigned')
        ->assertJsonPath('data.download_url', fn (string $url): bool => str_contains($url, 'signature='))
        ->assertJsonMissingPath('data.storage_path');

    $consentForm = ConsentForm::query()->firstOrFail();
    $originalPath = $consentForm->storage_path;

    expect(str_starts_with($originalPath, 'consent-forms/'))->toBeTrue();
    expect($consentForm->uploaded_by)->toBe($admin->id);
    Storage::disk('private')->assertExists($originalPath);

    $this->getJson('/api/consent-forms')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $consentForm->id)
        ->assertJsonStructure([
            'data' => [
                '*' => [
                    'id', 'girl_id', 'girl', 'uploaded_by', 'uploader',
                    'original_name', 'mime_type', 'size', 'status',
                    'status_label', 'download_url', 'created_at', 'updated_at',
                ],
            ],
            'links',
            'meta' => ['current_page', 'per_page', 'total', 'last_page'],
        ]);

    $this->getJson("/api/consent-forms/{$consentForm->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $consentForm->id)
        ->assertJsonPath('data.girl.unique_code', 'GRL-CONSENT-1')
        ->assertJsonMissingPath('data.storage_path');

    $this->patch("/api/consent-forms/{$consentForm->id}", [
        'file' => UploadedFile::fake()->createWithContent('consent-signed.pdf', '%PDF-1.4'),
        'status' => ConsentFormStatus::Signed->value,
    ])->assertOk()
        ->assertJsonPath('message', 'Consent form updated successfully.')
        ->assertJsonPath('data.original_name', 'consent-signed.pdf')
        ->assertJsonPath('data.status', 'signed')
        ->assertJsonPath('data.status_label', 'Signed');

    $consentForm->refresh();

    expect($consentForm->storage_path === $originalPath)->toBeFalse();
    expect($consentForm->uploaded_by)->toBe($admin->id);
    Storage::disk('private')->assertMissing($originalPath);
    Storage::disk('private')->assertExists($consentForm->storage_path);

    $replacementPath = $consentForm->storage_path;

    $this->deleteJson("/api/consent-forms/{$consentForm->id}")
        ->assertOk()
        ->assertJsonPath('message', 'Consent form deleted successfully.');

    $this->assertDatabaseMissing('consent_forms', ['id' => $consentForm->id]);
    Storage::disk('private')->assertMissing($replacementPath);
})->with([
    'admin' => [UserRole::Admin],
    'superadmin' => [UserRole::Superadmin],
]);

test('consent form uploads validate the girl file and status', function () {
    Storage::fake('private');

    $girl = Girl::factory()->create();

    Sanctum::actingAs(User::factory()->admin()->create());

    $this->post('/api/consent-forms', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['girl_id', 'file', 'status']);

    $this->post('/api/consent-forms', [
        'girl_id' => 999999,
        'file' => UploadedFile::fake()->create('consent.pdf', 1, 'application/pdf'),
        'status' => ConsentFormStatus::Signed->value,
    ])->assertUnprocessable()->assertJsonValidationErrors(['girl_id']);

    $this->post('/api/consent-forms', [
        'girl_id' => $girl->id,
        'file' => UploadedFile::fake()->create('malware.exe', 1, 'application/octet-stream'),
        'status' => ConsentFormStatus::Signed->value,
    ])->assertUnprocessable()->assertJsonValidationErrors(['file']);

    $this->post('/api/consent-forms', [
        'girl_id' => $girl->id,
        'file' => UploadedFile::fake()->create('huge.pdf', 10241, 'application/pdf'),
        'status' => 'pending',
    ])->assertUnprocessable()->assertJsonValidationErrors(['file', 'status']);

    $this->assertDatabaseMissing('consent_forms', ['girl_id' => $girl->id]);
    Storage::disk('private')->assertEmpty();
});

test('admins can filter consent forms by girl status and file name', function () {
    $admin = User::factory()->admin()->create();
    $targetGirl = Girl::factory()->create(['unique_code' => 'GRL-FILTER-1']);
    $otherGirl = Girl::factory()->create(['unique_code' => 'GRL-FILTER-2']);

    ConsentForm::factory()->for($targetGirl)->signed()->create([
        'original_name' => 'signed-consent.pdf',
    ]);
    ConsentForm::factory()->for($targetGirl)->create([
        'original_name' => 'unsigned-consent.pdf',
    ]);
    ConsentForm::factory()->for($otherGirl)->signed()->create([
        'original_name' => 'other-consent.pdf',
    ]);

    Sanctum::actingAs($admin);

    $this->getJson("/api/consent-forms?girl_id={$targetGirl->id}")
        ->assertOk()
        ->assertJsonCount(2, 'data');

    $this->getJson('/api/consent-forms?status=signed')
        ->assertOk()
        ->assertJsonCount(2, 'data');

    $this->getJson('/api/consent-forms?search=OTHER')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.original_name', 'other-consent.pdf');

    $this->getJson('/api/consent-forms?per_page=1')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('meta.per_page', 1);
});

test('consent files require both a valid signed url and admin authentication', function () {
    Storage::fake('private');

    $consentForm = ConsentForm::factory()->create([
        'original_name' => 'consent.pdf',
        'mime_type' => 'application/pdf',
    ]);

    Storage::disk('private')->put($consentForm->storage_path, '%PDF-1.4');

    $signedUrl = URL::temporarySignedRoute(
        'api.consent-forms.download',
        now()->addMinutes(10),
        ['consentForm' => $consentForm->id],
    );

    $this->getJson($signedUrl)->assertUnauthorized();

    Sanctum::actingAs(User::factory()->admin()->create());

    $this->getJson("/api/consent-forms/{$consentForm->id}/download")
        ->assertForbidden();

    $this->get($signedUrl)
        ->assertOk()
        ->assertDownload('consent.pdf');
});

test('a girl has many consent forms and an admin has many uploads', function () {
    $admin = User::factory()->admin()->create();
    $girl = Girl::factory()->create();

    ConsentForm::factory()->count(2)->for($girl)->create([
        'uploaded_by' => $admin->id,
    ]);

    expect($girl->consentForms()->count())->toBe(2);
    expect($admin->uploadedConsentForms()->count())->toBe(2);
});
